/**
 * ParentDashboardScreen — the parent app (M2-05, light theme per ADR-007).
 *
 * "Pregled": one card per child from `GET /api/parent/dashboard` → `family.children`
 * (traffic light + reasons, Care Score, 12-week progress, today's routines, last 7
 * days, pet mini status). Live: one private Reverb channel per pet patches / refetches
 * the cache; without a subscribed socket the query polls every 30 s. Tapping a child
 * opens the report (`ChildDetailScreen`). "Nadzor": children + devices, hard stop per
 * pet, quiet hours, parents + invite / join. M3-09: a banner (waiting for the purchase / game pauses soon)
 * opens the challenge paywall (`ChallengeScreen`); the simulated "Pasme" tab is gone.
 * M5-F01: "12-week challenge — buy" on the child card and detail, and the "Purchases /
 * challenge" row in Nadzor open the same paywall (it lists every dog that can be bought).
 * M5-08 validation signals: the H6 »dashboard opened« signal (`useDashboardOpenedSignal`), the
 * once-only acquisition card and the H7 fake door row »Dobili smo pravo žival« (v pripravi).
 */

import { useContext, useEffect, useRef, useState } from 'react';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';
import { Platform, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { Text } from '@/components/ui/Text';
import { BrandMark } from '@/components/brand/BrandLogo';
import { fonts, radius, tightTracking } from '@/theme';
import { LayoutDashboard, LogOut, Settings } from 'lucide-react-native';

import { ApiError, api } from '@/api/client';
import { isNoChildPaired, useParentDashboard } from '@/hooks/queries/useParentDashboard';
import { breedLabel, familyFromDashboard, petOfChild, type FamilyChild, type FamilyOverview } from '@/modules/family/family';
import type { RealPetPrefill } from '@/modules/realPet/realPet';
import { logout } from '@/modules/session/logout';
import { useAppStore } from '@/store/appStore';
import { usePushPromptOnFirstView } from '@/modules/push/usePushPromptOnFirstView';
import AddChildCard from '@/components/AddChildCard';
import ChildOverviewCard from '@/components/parent/ChildOverviewCard';
import JoinFamilyCard, { joinNoticeText, type JoinNotice } from '@/components/parent/JoinFamilyCard';
import ParentLiveChannels from '@/components/ParentLiveChannels';
import ServerUpdatingBanner from '@/components/ServerUpdatingBanner';
import { useServerOutage } from '@/store/serverStatusStore';
import { ErrorBanner, LoadingBlock, NoticeBanner, PARENT_COLORS as C } from '@/components/parent/ParentUi';
import ControlsScreen from '@/screens/parent/ControlsScreen';
import ChallengeScreen from '@/screens/parent/ChallengeScreen';
import UnusedPurchasePrompt from '@/components/parent/UnusedPurchasePrompt';
import UpgradeReminderCards from '@/components/parent/UpgradeReminderCards';
import { ChapterOfferCards } from '@/components/parent/ChapterOfferCard';
import { canUpgradePet } from '@/modules/plan/purchaseEntry';
import ChallengeBanner from '@/components/parent/ChallengeBanner';
import TimezoneSuggestionBanner from '@/components/parent/TimezoneSuggestionBanner';
import { petZoneOf } from '@/modules/familyZone/familyZone';
import AddChildScreen from '@/screens/parent/AddChildScreen';
import ChildDetailScreen from '@/screens/parent/ChildDetailScreen';
import ParentBreedGuideScreen from '@/screens/parent/ParentBreedGuideScreen';
import ParentFactCard from '@/components/parent/ParentFactCard';
import WishesScreen from '@/screens/parent/WishesScreen';
import WishesRow from '@/components/parent/WishesRow';
import { readWishesOpenCount } from '@/modules/wishes/wishes';
import { t } from '@/i18n';
import { catCount, petCountText } from '@/modules/species/species';
import { strings } from '@/i18n/strings';
import { pushTargetChild } from '@/modules/certificate/certificate';
import AcquisitionCard from '@/components/parent/AcquisitionCard';
import EmailVerificationCard from '@/components/parent/EmailVerificationCard';
import Phase2Row from '@/components/parent/Phase2Row';
import RealPetRow from '@/components/parent/RealPetRow';
import RealPetScreen from '@/screens/parent/RealPetScreen';
import { useRealPets } from '@/hooks/queries/useRealPetQueries';
import Phase2InterestScreen from '@/screens/parent/Phase2InterestScreen';
import StoryScreen from '@/screens/parent/StoryScreen';
import { storyStopsOffers } from '@/modules/story/story';
import { readPhase2Interest } from '@/modules/validation/phase2';
import { useDashboardOpenedSignal } from '@/modules/validation/useDashboardOpenedSignal';
import { useParentAccount } from '@/hooks/queries/useValidationQueries';
import {
  needsUserValidationFlag,
  phase2RowMode,
  readDashboardValidationFlag,
  readUserValidationFlag,
  validationSignalsOn,
} from '@/modules/validation/gate';

/** User-visible strings (`parent:dashboard`, M1-18). */
export const DASHBOARD_STRINGS = strings('parent', 'dashboard', {
  /** "2 otroka · 1 kuža" / "2 children · 1 dog"; with cats (`cats` of `pets`) "1 muca" / "1 kuža · 1 muca". */
  familySubtitle: (children: number, pets: number, cats = 0) =>
    t('parent:dashboard.familySubtitle', {
      children: t('parent:dashboard.counts.children', { count: children }),
      pets: petCountText('parent:dashboard.counts.dogs', pets, cats),
    }),
});

type Tab = 'dashboard' | 'controls';

/** `child` set = PIN for an existing child (pet choice or re-login); unset = new child. */
type Overlay =
  | { kind: 'none' }
  | { kind: 'addChild'; child?: FamilyChild; restart?: boolean }
  /** `logWalk`: opened from »Vpiši sprehod« → the detail scrolls to the log-walk card (M5-T12). */
  | { kind: 'child'; childId: number; logWalk?: boolean }
  /** `backToChildId`: opened from a child's detail → "Back" returns there (M5-F01). */
  /** `focusPetId` (M6-U01): opened from a free pet's »Začni 12-tedenski izziv« → the upgrade copy for that pet. */
  | { kind: 'challenge'; backToChildId?: number; focusPetId?: number }
  /** M6-W05 »Želje« (dashboard row or a tapped `wish_created` push). */
  | { kind: 'wishes' }
  /** M5-08 H7 fake door »Dobili smo pravo žival« (v pripravi). */
  | { kind: 'phase2' }
  /** M6-P03 »Moj pravi ljubljenček« (admin switch on for the family). */
  | { kind: 'realPet'; prefill?: RealPetPrefill }
  /** M6-C08 »Vajina zgodba« / the memories of a pet; `auto` = opened by itself after the last chapter. */
  | { kind: 'story'; petId: number; auto?: boolean; backToChildId?: number }
  /** M5-R09d »Vodnik po pasmi« (dashboard card or »O pasmi« in a child's detail → back there). */
  | { kind: 'breedGuide'; petId: number; backToChildId?: number };

/** QA n3: where the "updating" pill sits — above the measured tab bar (0 when none) and the safe area. */
export function updatingBannerBottom(tabBarHeight: number, safeBottom: number): number {
  return Math.max(tabBarHeight, safeBottom) + 12;
}

function BottomNavBar({
  activeTab,
  onSelect,
  onHeight,
}: {
  activeTab: Tab;
  onSelect: (tab: Tab) => void;
  onHeight?: (height: number) => void;
}) {
  useEffect(() => () => onHeight?.(0), [onHeight]);
  const tabs: { id: Tab; label: string; Icon: typeof LayoutDashboard }[] = [
    { id: 'dashboard', label: DASHBOARD_STRINGS.tabs.dashboard, Icon: LayoutDashboard },
    { id: 'controls', label: DASHBOARD_STRINGS.tabs.controls, Icon: Settings },
  ];
  return (
    <View style={styles.navBar} onLayout={(e) => onHeight?.(e.nativeEvent.layout.height)} testID="parent-tab-bar">
      {tabs.map(({ id, label, Icon }) => {
        const active = activeTab === id;
        return (
          <Pressable
            key={id}
            onPress={() => onSelect(id)}
            style={[styles.navTab, active && styles.navTabActive]}
            accessibilityRole="tab"
            accessibilityState={{ selected: active }}
            testID={`tab-${id}`}
          >
            <Icon color={active ? C.accent : C.faint} size={22} />
            <Text style={[styles.navLabel, active && styles.navLabelActive]}>{label}</Text>
          </Pressable>
        );
      })}
    </View>
  );
}

export default function ParentDashboardScreen() {
  const [activeTab, setActiveTab] = useState<Tab>('dashboard');
  const [overlay, setOverlay] = useState<Overlay>({ kind: 'none' });
  // A code, not text: translated at render so it follows a language switch (M1-18 review).
  const [notice, setNotice] = useState<JoinNotice | null>(null);
  const dashboard = useParentDashboard();
  // M5-F13: during a deploy the calm banner replaces error banners; the last data stays.
  const serverUpdating = useServerOutage();
  // QA n3: the pill sits above the real tab bar (measured; overlays have none) and the safe area.
  const [tabBarHeight, setTabBarHeight] = useState(0);
  const safeBottom = useContext(SafeAreaInsetsContext)?.bottom ?? 0;
  const noChild = isNoChildPaired(dashboard.data);
  const family = familyFromDashboard(dashboard.data);
  // M6-W05: null on an older server → no »Želje« row.
  const wishesOpenCount = readWishesOpenCount(dashboard.data);
  const children = family?.children ?? [];
  const livePetIds = (family?.pets ?? []).filter((p) => p.is_active && !p.is_game_over).map((p) => p.id);
  // M5-08: the signed-in parent (H6 signal, acquisition card, e-mail prefill of the fake door).
  const user = useAppStore((s) => s.user);
  const parentId = user?.role === 'parent' ? user.id : null;
  // M5-08 admin switch »Validation signals«: the dashboard's flag wins, else GET /api/user; missing = off.
  const dashboardFlag = readDashboardValidationFlag(dashboard.data);
  const account = useParentAccount(parentId !== null && needsUserValidationFlag(dashboard.data !== undefined, dashboardFlag));
  const signalsOn = parentId !== null && validationSignalsOn(dashboardFlag, readUserValidationFlag(account.data));
  // H6: mounted per parent; the switch only gates sending (unknown while loading → a launch waits for it).
  const signalsKnown = dashboard.data !== undefined && (dashboardFlag !== null || account.isFetched);
  useDashboardOpenedSignal(parentId, signalsKnown ? signalsOn : null);
  // M5-08 H7: null on an older server → no »Dobili smo pravo žival« row.
  const phase2 = readPhase2Interest(dashboard.data);
  // Off → hidden, except the thank-you row for a parent with a live »Obvestite me« (GDPR withdrawal).
  const phase2Mode = phase2RowMode(signalsOn, phase2, children.length > 0);
  // M6-P03: »Moj pravi ljubljenček« — shown only while the server says it is on for this family;
  // then it replaces the fake door. Older server / off → hidden.
  const realPets = useRealPets(parentId !== null);
  const realPetOn = realPets.data?.enabled === true;
  const openPhase2 = () => {
    // Fire and forget — a failure never blocks the screen; never with the switch off (withdraw-only row).
    if (phase2Mode === 'full') void api.reportPhase2Viewed().catch(() => undefined);
    setOverlay({ kind: 'phase2' });
  };

  const openAddChild = () => setOverlay({ kind: 'addChild' });
  const openChildPin = (child: FamilyChild) => setOverlay({ kind: 'addChild', child });
  // M2-07: a new pet for a child whose pet went to the shelter (no PIN).
  const openRestart = (child: FamilyChild) => setOverlay({ kind: 'addChild', child, restart: true });
  const openChild = (child: FamilyChild) => setOverlay({ kind: 'child', childId: child.id });
  const openLogWalk = (child: FamilyChild) => {
    setActiveTab('dashboard');
    setOverlay({ kind: 'child', childId: child.id, logWalk: true });
  };
  const pushTargetOpen = useAppStore((s) => s.pushTarget !== null);
  const closeOverlay = () => setOverlay({ kind: 'none' });
  const openChallenge = (backToChildId?: number, focusPetId?: number) => setOverlay({ kind: 'challenge', backToChildId, focusPetId });

  const openStory = (petId: number, backToChildId?: number) => setOverlay({ kind: 'story', petId, backToChildId });
  // M6-C08 (§4a.1): after the last chapter the story opens by itself — once (the server remembers
  // it; the ref covers a failed report within this session), never over another screen.
  const autoOpened = useRef(false);
  const autoStoryPetId = family?.pets.find((p) => p.story.autoOpen)?.id ?? null;
  const overlayKind = overlay.kind;
  useEffect(() => {
    if (autoStoryPetId === null || autoOpened.current || overlayKind !== 'none' || activeTab !== 'dashboard' || pushTargetOpen) return;
    autoOpened.current = true;
    setOverlay({ kind: 'story', petId: autoStoryPetId, auto: true });
  }, [autoStoryPetId, overlayKind, activeTab, pushTargetOpen]);

  // The child shown in the detail left the family list (removed / other parent's change)
  // → back to the overview instead of a stale or empty screen.
  const detailMissing =
    overlay.kind === 'child' && dashboard.data !== undefined && !children.some((c) => c.id === overlay.childId);
  useEffect(() => {
    if (detailMissing) setOverlay({ kind: 'none' });
  }, [detailMissing]);

  // A tapped push (M3-02) → the detail of the (first) child caring for that pet; M2-01d
  // `challenge_completed` → the child whose challenge ended (`pushTargetChild`). Waits
  // for the dashboard; a pet that is not (any more) in the family just clears the target.
  // PR #35: first view of the session → ask about alarms while undecided.
  usePushPromptOnFirstView('parent');
  const pushTarget = useAppStore((s) => s.pushTarget);
  const setPushTarget = useAppStore((s) => s.setPushTarget);
  useEffect(() => {
    if (pushTarget === null) return;
    // M6-W05: a wish push opens the wish list (no pet / child in its data).
    if (pushTarget.type === 'wish_created') {
      setOverlay({ kind: 'wishes' });
      setPushTarget(null);
      return;
    }
    // M6-P04: a real pet's reminder opens »Moj pravi ljubljenček« (not a game pet's page).
    if (pushTarget.type === 'real_pet_reminder') {
      setActiveTab('dashboard');
      setOverlay({ kind: 'realPet' });
      setPushTarget(null);
      return;
    }
    if (dashboard.data === undefined || pushTarget.petId === null) return;
    // M6-U02: the day-7 reminder opens the upgrade for that pet (only while the server allows it).
    if (pushTarget.type === 'upgrade_reminder') {
      const target = family?.pets.find((p) => p.id === pushTarget.petId);
      if (target && canUpgradePet(target)) {
        setActiveTab('dashboard');
        openChallenge(undefined, target.id);
        setPushTarget(null);
        return;
      }
    }
    const child = pushTargetChild(children, pushTarget.petId, pushTarget.type ?? null);
    if (child) {
      setActiveTab('dashboard');
      setOverlay({ kind: 'child', childId: child.id });
    }
    setPushTarget(null);
  }, [pushTarget, dashboard.data, children, family, setPushTarget]);

  // One stable position for the live subscriptions, whatever tab / overlay is shown.
  return (
    <View style={styles.root}>
      <ParentLiveChannels petIds={livePetIds} />
      {renderContent()}
      {/* Over every parent screen (tabs and overlays), above the tab bar; never takes touches. */}
      {serverUpdating && (
        <ServerUpdatingBanner
          tone="light"
          style={[styles.updatingSlot, { bottom: updatingBannerBottom(tabBarHeight, safeBottom) }]}
          testID="parent-server-updating"
        />
      )}
    </View>
  );

  function renderContent() {
    if (overlay.kind === 'addChild') {
      return (
        <AddChildScreen
          child={overlay.child}
          restart={overlay.restart === true}
          onBack={() => {
            closeOverlay();
            void dashboard.refetch();
          }}
        />
      );
    }

    // Before the tabs: the paywall also opens from the "Nadzor" tab (M5-F01) and returns there.
    if (overlay.kind === 'challenge') {
      const backTo = overlay.backToChildId;
      return (
        <ChallengeScreen
          family={family}
          focusPetId={overlay.focusPetId}
          onBack={() => {
            setOverlay(backTo !== undefined ? { kind: 'child', childId: backTo } : { kind: 'none' });
            void dashboard.refetch();
          }}
        />
      );
    }

    if (overlay.kind === 'wishes') {
      return (
        <WishesScreen
          family={family}
          onBack={() => {
            closeOverlay();
            void dashboard.refetch();
          }}
        />
      );
    }

    if (overlay.kind === 'realPet') {
      return <RealPetScreen onBack={closeOverlay} prefill={overlay.prefill ?? null} />;
    }

    const storyPet = overlay.kind === 'story' ? family?.pets.find((p) => p.id === overlay.petId) : undefined;
    if (overlay.kind === 'story' && family && storyPet) {
      const backTo = overlay.backToChildId;
      return (
        <StoryScreen
          pet={storyPet}
          family={family}
          autoOpened={overlay.auto === true}
          onBack={() => setOverlay(backTo !== undefined ? { kind: 'child', childId: backTo } : { kind: 'none' })}
          onOpenRealPet={realPetOn ? () => setOverlay({ kind: 'realPet', prefill: realPetPrefill(family, storyPet.id) }) : undefined}
          onOpenChild={(childId) => setOverlay({ kind: 'child', childId })}
          onAddChild={openAddChild}
          onNewPet={openRestart}
        />
      );
    }

    if (overlay.kind === 'phase2') {
      return <Phase2InterestScreen state={phase2} accountEmail={user?.email ?? null} onBack={closeOverlay} />;
    }

    if (overlay.kind === 'breedGuide' && family) {
      const backTo = overlay.backToChildId;
      return (
        <ParentBreedGuideScreen
          family={family}
          petId={overlay.petId}
          onBack={() => setOverlay(backTo !== undefined ? { kind: 'child', childId: backTo } : { kind: 'none' })}
        />
      );
    }

    const detailChild = overlay.kind === 'child' ? children.find((c) => c.id === overlay.childId) : undefined;
    if (overlay.kind === 'child' && family && detailChild) {
      return (
        <ChildDetailScreen
          child={detailChild}
          family={family}
          onBack={closeOverlay}
          onOpenChallenge={() => openChallenge(detailChild.id)}
          onUpgradeChallenge={(petId) => openChallenge(detailChild.id, petId)}
          focusLogWalk={overlay.logWalk === true}
          onOpenBreedGuide={(petId) => setOverlay({ kind: 'breedGuide', petId, backToChildId: detailChild.id })}
          onOpenStory={(petId) => openStory(petId, detailChild.id)}
        />
      );
    }

    if (activeTab === 'controls') {
      return (
        <>
          <ControlsScreen
            onBack={() => setActiveTab('dashboard')}
            family={family}
            onAddChild={openAddChild}
            onChildPin={openChildPin}
            onLogWalk={openLogWalk}
            onOpenChallenge={() => openChallenge()}
            notice={notice}
            onNotice={setNotice}
          />
          <BottomNavBar activeTab={activeTab} onSelect={setActiveTab} onHeight={setTabBarHeight} />
        </>
      );
    }

    const offline = dashboard.isError && !(dashboard.error instanceof ApiError);
    const subtitle =
      family && children.length > 0
        ? DASHBOARD_STRINGS.familySubtitle(children.length, family.pets.length, catCount(family.pets))
        : dashboard.data
          ? DASHBOARD_STRINGS.noChildSubtitle
          : '';

    return (
      <>
        <View style={styles.header}>
          <BrandMark size={36} tone="light" testID="dashboard-brand-mark" />
          <View style={styles.flex}>
            <Text style={styles.headerTitle}>{DASHBOARD_STRINGS.title}</Text>
            {subtitle !== '' && <Text style={styles.headerSubtitle}>{subtitle}</Text>}
          </View>
          <Pressable
            style={({ pressed }) => [styles.logoutButton, pressed && styles.pressed]}
            onPress={() => void logout()}
            accessibilityRole="button"
            accessibilityLabel={DASHBOARD_STRINGS.logout}
          >
            <LogOut color={C.muted} size={18} />
          </Pressable>
        </View>

        <ScrollView style={styles.flex} contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
          <ChallengeBanner family={family} onOpen={() => openChallenge()} />
          {/* M2-10b: »Potrdite e-pošto« while the server says the e-mail is not confirmed (never blocks). */}
          {dashboard.data && <EmailVerificationCard />}
          {/* M6-U01 (§5.3): a purchase on no pet yet (late webhook, several pets waiting) → choose a pet. */}
          <UnusedPurchasePrompt family={family} onChoose={() => openChallenge()} />
          {/* M6-U02 (U5 / D1): a free pet's first 7 days went well → »Je čas za pravi preizkus?« */}
          <UpgradeReminderCards family={family} onUpgrade={(petId) => openChallenge(undefined, petId)} />
          {/* M6-C06 (CHAPTERS_SPEC §2.3): the challenge ended → »Ste že dobili pravega psa?« / chapter 2. */}
          {family && (
            <ChapterOfferCards
              // M6-C08 (§4a.4 rule 4): no repeated offers once the parent chose »real pet« / »enough«.
              kids={children.filter((c) => {
                const pet = petOfChild(c, family);
                return pet === null || !storyStopsOffers(pet.story);
              })}
              petName={(petId) => family.pets.find((p) => p.id === petId)?.name ?? ''}
              onRealPet={realPetOn ? (petId) => setOverlay({ kind: 'realPet', prefill: realPetPrefill(family, petId) }) : phase2 !== null && phase2Mode !== 'hidden' ? openPhase2 : undefined}
            />
          )}
          {/* David 2026-11-09: per pet — only the pets cared for on this phone are suggested. */}
          <TimezoneSuggestionBanner familyZone={family?.timezone ?? null} pets={family?.pets ?? []} />
          {wishesOpenCount !== null && children.length > 0 && (
            <WishesRow count={wishesOpenCount} onPress={() => setOverlay({ kind: 'wishes' })} />
          )}
          {notice && <NoticeBanner text={joinNoticeText(notice)} closeLabel={DASHBOARD_STRINGS.closeNotice} onClose={() => setNotice(null)} />}
          {dashboard.isError && !serverUpdating && (
            <ErrorBanner
              text={
                dashboard.data
                  ? offline
                    ? DASHBOARD_STRINGS.offline
                    : DASHBOARD_STRINGS.loadError
                  : DASHBOARD_STRINGS.firstLoadError
              }
              retryLabel={DASHBOARD_STRINGS.retry}
              onRetry={() => void dashboard.refetch()}
              offline={offline}
              testID="dashboard-error"
            />
          )}

          {dashboard.isPending || (serverUpdating && !dashboard.data) ? (
            <LoadingBlock text={DASHBOARD_STRINGS.loading} testID="dashboard-loading" />
          ) : !dashboard.data ? null : children.length === 0 ? (
            <>
              <AddChildCard onPress={openAddChild} />
              {(noChild || family === null || family.pets.length === 0) && <JoinFamilyCard onJoined={setNotice} />}
            </>
          ) : (
            children.map((child) => (
              <ChildOverviewCard
                key={child.id}
                child={child}
                pet={family ? petOfChild(child, family) : null}
                // David 2026-11-09: the child's pet's own clock (else the family default).
                timezone={petZoneOf(family ? petOfChild(child, family) : null, family?.timezone ?? null) ?? 'Europe/Ljubljana'}
                onOpen={openChild}
                onLogWalk={openLogWalk}
                onChildPin={openChildPin}
                onRestart={openRestart}
                onOpenStory={(petId) => openStory(petId)}
                onOpenChallenge={() => openChallenge()}
                onUpgradeChallenge={(petId) => openChallenge(undefined, petId)}
              />
            ))
          )}
          {/* M5-R09d (§4.1): calm »Ali ste vedeli?« card under the children — never a window or a push. */}
          {family && children.length > 0 && (
            <ParentFactCard family={family} onOpenGuide={(petId) => setOverlay({ kind: 'breedGuide', petId })} />
          )}
          {/* M5-08: once-only »Kje ste izvedeli za PetPrep?« and the calm H7 row, below the children. */}
          {dashboard.data && parentId !== null && signalsOn && <AcquisitionCard userId={parentId} />}
          {realPetOn && realPets.data && <RealPetRow pets={realPets.data.pets} onPress={() => setOverlay({ kind: 'realPet' })} />}
          {!realPetOn && phase2 !== null && phase2Mode !== 'hidden' && <Phase2Row state={phase2} onPress={openPhase2} />}
        </ScrollView>

        <BottomNavBar activeTab={activeTab} onSelect={setActiveTab} onHeight={setTabBarHeight} />
      </>
    );
  }
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: C.bg },
  updatingSlot: { position: 'absolute', left: 0, right: 0, zIndex: 50 },
  flex: { flex: 1 },
  header: {
    paddingTop: Platform.OS === 'ios' ? 56 : 40,
    paddingHorizontal: 20,
    paddingBottom: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: C.card,
    borderBottomWidth: 1,
    borderBottomColor: C.border,
  },
  headerTitle: { fontFamily: fonts.display, fontSize: 22, letterSpacing: tightTracking(22), color: C.text },
  headerSubtitle: { fontSize: 13, color: C.muted, marginTop: 2 },
  logoutButton: {
    width: 44,
    height: 44,
    borderRadius: radius.button,
    backgroundColor: C.divider,
    alignItems: 'center',
    justifyContent: 'center',
  },
  content: { padding: 16, gap: 14, paddingBottom: 30 },
  navBar: {
    flexDirection: 'row',
    borderTopWidth: 1,
    borderTopColor: C.border,
    backgroundColor: C.card,
    paddingBottom: Platform.OS === 'ios' ? 24 : 8,
  },
  navTab: { flex: 1, alignItems: 'center', paddingVertical: 10 },
  navTabActive: { borderTopWidth: 2, borderTopColor: C.accent },
  navLabel: { marginTop: 3, fontSize: 11, fontWeight: '600', color: C.faint },
  navLabelActive: { color: C.accent },
  pressed: { opacity: 0.7 },
});

/** M6-P06: »Dobili smo …« at the certificate pre-fills the real pet from the virtual one (a mutt → no breed). */
export function realPetPrefill(family: FamilyOverview, petId: number): RealPetPrefill | undefined {
  const pet = family.pets.find((p) => p.id === petId);
  if (!pet) return undefined;
  const species = pet.species === 'cat' ? 'cat' : 'dog';
  const breed = pet.breed_type && pet.breed_type !== 'mutt' && pet.breed_type !== 'domestic_cat' ? breedLabel(pet.breed_type, species) : null;
  return { fromPetId: pet.id, species, breedName: breed };
}
