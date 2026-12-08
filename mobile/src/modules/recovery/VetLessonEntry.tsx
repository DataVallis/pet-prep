/**
 * »Lekcija pri veterinarju« on the vet lock screen (M6-V02, VET_RECOVERY_SPEC §3): while the
 * pet is at the vet the child can't do anything else, so the lesson opens here. Reads the
 * child state the HUD below already keeps in the query cache (no fetch of its own); without
 * a query client (a bare lock screen) or a recovery with an open lesson it renders nothing.
 */

import { useContext, useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { QueryClientContext, skipToken, useQuery, type QueryClient } from '@tanstack/react-query';

import { childPetKey } from '@/hooks/queries/useChildPet';
import { PrimaryButton } from '@/modules/catCare/CatGameParts';
import type { ChildPetView } from '@/modules/childPet/childPetView';
import { RECOVERY_STRINGS as R } from '@/modules/recovery/recovery';
import RecoveryOverlay from '@/modules/recovery/RecoveryOverlay';
import { palette } from '@/theme';

export function VetLessonEntry() {
  const client = useContext(QueryClientContext);
  return client === undefined ? null : <Entry client={client} />;
}

function Entry({ client }: { client: QueryClient }) {
  const { data: view } = useQuery<ChildPetView>({ queryKey: childPetKey, queryFn: skipToken }, client);
  const [open, setOpen] = useState(false);
  const recovery = view?.recovery ?? null;
  if (view === undefined || recovery === null) return null;
  const lesson = recovery.lesson;
  if (open) {
    return (
      <View style={styles.full}>
        <RecoveryOverlay view={view} startOn="lesson" onClose={() => setOpen(false)} />
      </View>
    );
  }
  if (!lesson.available && !lesson.in_progress) return null;
  return (
    <View style={styles.button}>
      <PrimaryButton label={lesson.in_progress ? R.lessonResume : R.lessonTitle} onPress={() => setOpen(true)} testID="locked-vet-lesson" />
    </View>
  );
}

const styles = StyleSheet.create({
  button: { marginTop: 20, minWidth: 260 },
  full: { ...StyleSheet.absoluteFill, zIndex: 60, backgroundColor: palette.graphite },
});
