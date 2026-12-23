/**
 * M6-N04 (CERTIFICATE_SPEC §1): the certificate as a picture — made on the phone from the shown
 * card (nothing is uploaded), then the system share sheet or the photo library (write only; the
 * app never reads photos). Only a parent opens it.
 */

import type { RefObject } from 'react';
import type { View } from 'react-native';
import { ImageFormat, makeImageFromView } from '@shopify/react-native-skia';
import { File, Paths } from 'expo-file-system';
import * as MediaLibrary from 'expo-media-library';
import * as Sharing from 'expo-sharing';

/** One file, overwritten every time (cache folder). No personal data in the name. */
export const PICTURE_FILE = 'petprep-certificate.png';

/** Render the card to a PNG in the cache; its `file://` URI. Throws when it cannot be made. */
export async function makePicture(card: RefObject<View | null>): Promise<string> {
  const image = await makeImageFromView(card);
  if (image === null) throw new Error('certificate picture: no image');
  const file = new File(Paths.cache, PICTURE_FILE);
  file.create({ overwrite: true });
  file.write(image.encodeToBytes(ImageFormat.PNG));
  return file.uri;
}

export async function sharePicture(card: RefObject<View | null>): Promise<void> {
  const uri = await makePicture(card);
  await Sharing.shareAsync(uri, { mimeType: 'image/png', UTI: 'public.png' });
}

/** `denied` = the parent did not allow adding to the photos. */
export async function savePicture(card: RefObject<View | null>): Promise<'saved' | 'denied'> {
  const permission = await MediaLibrary.requestPermissionsAsync(true);
  if (!permission.granted) return 'denied';
  await MediaLibrary.Asset.create(await makePicture(card));
  return 'saved';
}
