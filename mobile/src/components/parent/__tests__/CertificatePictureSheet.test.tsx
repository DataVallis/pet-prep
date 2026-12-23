/** M6-N04 — the certificate picture: the child's name is off by default, share, save, a refused permission, a failed photo. */
import { fireEvent, render, screen, waitFor } from '@testing-library/react-native';
import * as MediaLibrary from 'expo-media-library';
import * as Sharing from 'expo-sharing';

import CertificatePictureSheet from '@/components/parent/CertificatePictureSheet';
import type { ParentCertificate } from '@/modules/certificate/certificate';

const mockWrite = jest.fn();
jest.mock('expo-file-system', () => ({
  Paths: { cache: 'file:///cache' },
  File: class {
    uri: string;
    constructor(dir: string, name: string) {
      this.uri = `${dir}/${name}`;
    }
    create() {}
    write(bytes: Uint8Array) {
      mockWrite(bytes);
    }
  },
}));

const certificate = {
  id: 3,
  child_name: 'Maja',
  pet_name: 'Luna',
  care_score: 88,
  chapter: 1,
  defaults: { child_name: 'Maja', pet_name: 'Luna', locale: 'sl' },
} as unknown as ParentCertificate;
const FILE = 'file:///cache/petprep-certificate.png';
const names = () => screen.getByTestId('certificate-picture-names').props.children;

beforeEach(() => jest.clearAllMocks());

it('hides the child’s name until the parent turns it on', () => {
  render(<CertificatePictureSheet certificate={certificate} photoUrl={null} onClose={jest.fn()} />);
  expect(names()).toBe('Luna');
  expect(screen.queryByText(/Maja/)).toBeNull();
  fireEvent(screen.getByTestId('certificate-picture-child'), 'valueChange', true);
  expect(names()).toBe('Maja + Luna');
});

it('shares and saves only once the photo is drawn', async () => {
  render(<CertificatePictureSheet certificate={certificate} photoUrl="https://api.test/p.jpg" onClose={jest.fn()} />);
  fireEvent.press(screen.getByTestId('certificate-picture-share'));
  expect(Sharing.shareAsync).not.toHaveBeenCalled();
  fireEvent(screen.getByTestId('certificate-picture-photo'), 'load');

  fireEvent.press(screen.getByTestId('certificate-picture-share'));
  await waitFor(() => expect(Sharing.shareAsync).toHaveBeenCalledWith(FILE, expect.objectContaining({ mimeType: 'image/png' })));
  await waitFor(() => expect(screen.getByTestId('certificate-picture-save').props.accessibilityState.disabled).toBe(false));
  fireEvent.press(screen.getByTestId('certificate-picture-save'));
  await screen.findByTestId('certificate-picture-note-saved');
  // Write-only permission: the app never asks to read the photos.
  expect(MediaLibrary.requestPermissionsAsync).toHaveBeenCalledWith(true);
  expect(MediaLibrary.Asset.create).toHaveBeenCalledWith(FILE);
});

it('explains a refused permission; a broken photo falls back to the mark', async () => {
  (MediaLibrary.requestPermissionsAsync as jest.Mock).mockResolvedValueOnce({ granted: false });
  render(<CertificatePictureSheet certificate={certificate} photoUrl="https://api.test/p.jpg" onClose={jest.fn()} />);
  fireEvent(screen.getByTestId('certificate-picture-photo'), 'error');
  expect(screen.queryByTestId('certificate-picture-photo')).toBeNull();
  fireEvent.press(screen.getByTestId('certificate-picture-save'));
  await screen.findByTestId('certificate-picture-note-denied');
  expect(MediaLibrary.Asset.create).not.toHaveBeenCalled();
});
