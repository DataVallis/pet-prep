/**
 * M6-N04: the certificate as a picture for the parent — pet photo, pet name, Care Score,
 * petprep.si; the child's name only when the parent turns it on (off by default: a minor).
 * »Deli« = the system share sheet, »Shrani sliko« = the photo library.
 */

import { useContext, useRef, useState } from 'react';
import { ActivityIndicator, Image, Pressable, ScrollView, StyleSheet, Switch, View } from 'react-native';
import { Download, Share2, X } from 'lucide-react-native';
import { SafeAreaInsetsContext } from 'react-native-safe-area-context';

import { BrandLogo, BrandMark } from '@/components/brand/BrandLogo';
import { Text } from '@/components/ui/Text';
import { PARENT_COLORS as C } from '@/components/parent/ParentUi';
import { t } from '@/i18n';
import type { ParentCertificate } from '@/modules/certificate/certificate';
import { savePicture, sharePicture } from '@/modules/certificate/certificatePicture';
import { MIN_TOUCH, fonts, palette, radius, tightTracking } from '@/theme';

/** 4 : 5 portrait; at 3× = 1080 × 1350. */
const WIDTH = 320;
const HEIGHT = 400;
const PHOTO = 210;

interface CertificatePictureSheetProps {
  certificate: ParentCertificate;
  /** The pet's own stored picture (signed URL); null → the brand mark. */
  photoUrl: string | null;
  onClose: () => void;
  testID?: string;
}

type Note = 'saved' | 'denied' | 'error';

export default function CertificatePictureSheet({ certificate, photoUrl, onClose, testID = 'certificate-picture' }: CertificatePictureSheetProps) {
  const insets = useContext(SafeAreaInsetsContext);
  const card = useRef<View>(null);
  const [showChild, setShowChild] = useState(false);
  const [photo, setPhoto] = useState<'loading' | 'ready' | 'none'>(photoUrl === null ? 'none' : 'loading');
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState<Note | null>(null);

  const pet = certificate.pet_name ?? certificate.defaults.pet_name;
  const child = certificate.child_name ?? certificate.defaults.child_name;
  const score = certificate.care_score ?? 0;
  const weeks = certificate.chapter === 2 ? 8 : certificate.chapter === 3 ? 6 : 12;

  const run = async (action: () => Promise<Note | null>) => {
    if (busy) return;
    setBusy(true);
    setNote(null);
    try {
      setNote(await action());
    } catch {
      setNote('error');
    } finally {
      setBusy(false);
    }
  };
  const disabled = busy || photo === 'loading';

  return (
    <View style={[styles.root, { paddingTop: (insets?.top ?? 0) + 12, paddingBottom: insets?.bottom ?? 0 }]} testID={testID} accessibilityViewIsModal>
      <View style={styles.header}>
        <Text style={styles.title} accessibilityRole="header">
          {t('extras:picture.title')}
        </Text>
        <Pressable onPress={onClose} accessibilityRole="button" accessibilityLabel={t('extras:picture.close')} style={styles.close} testID={`${testID}-close`}>
          <X color={C.text} size={22} />
        </Pressable>
      </View>
      <ScrollView contentContainerStyle={styles.content}>
        {/* `collapsable={false}`: Android must keep the native view that is drawn into the picture. */}
        <View ref={card} collapsable={false} style={styles.card} accessible accessibilityRole="image" accessibilityLabel={t('extras:picture.a11y', { pet, score })}>
          <View style={styles.photo}>
            {photoUrl !== null && photo !== 'none' ? (
              <Image
                source={{ uri: photoUrl }}
                style={styles.photoImage}
                resizeMode="cover"
                onLoad={() => setPhoto('ready')}
                onError={() => setPhoto('none')}
                testID={`${testID}-photo`}
              />
            ) : (
              <BrandMark size={120} tone="light" />
            )}
          </View>
          <Text style={styles.heading} numberOfLines={1} adjustsFontSizeToFit>
            {t('extras:picture.heading')}
          </Text>
          <Text style={styles.names} numberOfLines={1} adjustsFontSizeToFit testID={`${testID}-names`}>
            {showChild ? `${child} + ${pet}` : pet}
          </Text>
          <Text style={styles.facts}>{t('extras:picture.score', { score })}</Text>
          <Text style={styles.facts}>{t('extras:picture.weeks', { count: weeks })}</Text>
          <View style={styles.footer}>
            <BrandLogo width={110} />
            <Text style={styles.site}>petprep.si</Text>
          </View>
        </View>

        <View style={styles.row}>
          <Text style={styles.rowLabel}>{t('extras:picture.childOn')}</Text>
          <Switch value={showChild} onValueChange={setShowChild} accessibilityLabel={t('extras:picture.childOn')} testID={`${testID}-child`} />
        </View>
        <Text style={styles.muted}>{t('extras:picture.childNote')}</Text>

        <Pressable
          style={({ pressed }) => [styles.primary, disabled && styles.disabled, pressed && styles.pressed]}
          disabled={disabled}
          accessibilityRole="button"
          accessibilityState={{ disabled, busy }}
          onPress={() => void run(async () => (await sharePicture(card), null))}
          testID={`${testID}-share`}
        >
          {disabled ? <ActivityIndicator color={palette.white} /> : <Share2 color={palette.white} size={18} />}
          <Text style={styles.primaryText}>{t(photo === 'loading' ? 'extras:picture.loading' : 'extras:picture.share')}</Text>
        </Pressable>
        <Pressable
          style={({ pressed }) => [styles.secondary, disabled && styles.disabled, pressed && styles.pressed]}
          disabled={disabled}
          accessibilityRole="button"
          accessibilityState={{ disabled }}
          onPress={() => void run(() => savePicture(card))}
          testID={`${testID}-save`}
        >
          <Download color={C.accent} size={18} />
          <Text style={styles.secondaryText}>{t('extras:picture.save')}</Text>
        </Pressable>
        {note !== null && (
          <Text style={[styles.note, note !== 'saved' && styles.noteError]} accessibilityRole="alert" testID={`${testID}-note-${note}`}>
            {t(`extras:picture.${note}`)}
          </Text>
        )}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: C.bg },
  header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 20 },
  title: { fontFamily: fonts.displayBold, fontSize: 20, letterSpacing: tightTracking(20), color: C.text },
  close: { width: MIN_TOUCH, height: MIN_TOUCH, alignItems: 'center', justifyContent: 'center' },
  content: { padding: 20, gap: 12 },
  card: { alignSelf: 'center', width: WIDTH, height: HEIGHT, backgroundColor: palette.fog, alignItems: 'center', overflow: 'hidden' },
  photo: { width: WIDTH, height: PHOTO, backgroundColor: palette.mint, alignItems: 'center', justifyContent: 'center', marginBottom: 12 },
  photoImage: { width: WIDTH, height: PHOTO },
  heading: { paddingHorizontal: 16, fontFamily: fonts.displayBold, fontSize: 22, lineHeight: 28, letterSpacing: tightTracking(22), color: palette.graphite },
  names: { paddingHorizontal: 16, marginBottom: 4, fontSize: 18, lineHeight: 24, fontWeight: '700', color: C.link },
  facts: { fontSize: 14, lineHeight: 20, color: palette.graphite },
  footer: {
    position: 'absolute',
    left: 16,
    right: 16,
    bottom: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  site: { fontSize: 13, fontWeight: '700', color: palette.graphite },
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: MIN_TOUCH, gap: 12 },
  rowLabel: { flex: 1, fontSize: 15, fontWeight: '600', color: C.text },
  muted: { fontSize: 13, lineHeight: 18, color: C.muted },
  primary: {
    flexDirection: 'row',
    gap: 8,
    minHeight: 48,
    borderRadius: radius.button,
    backgroundColor: C.accent,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
  },
  primaryText: { fontSize: 15, fontWeight: '700', color: palette.white },
  secondary: {
    flexDirection: 'row',
    gap: 8,
    minHeight: MIN_TOUCH,
    borderRadius: radius.button,
    borderWidth: 1,
    borderColor: C.border,
    backgroundColor: C.card,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
  },
  secondaryText: { fontSize: 15, fontWeight: '700', color: C.accent },
  note: { fontSize: 14, lineHeight: 20, color: C.greenText },
  noteError: { color: C.redText },
  disabled: { opacity: 0.6 },
  pressed: { opacity: 0.85 },
});
