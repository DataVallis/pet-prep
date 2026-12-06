/**
 * AUDIT-2026-11-25 §3 (security fixes 2026-12-05): store builds allow HTTPS only;
 * development builds may reach a local http backend.
 */
import appJson from '../../../app.json';
import { withCleartextForDev } from '../../../app.config';

type Config = Parameters<typeof withCleartextForDev>[0];
type Plist = Record<string, unknown> & { NSAppTransportSecurity: Record<string, boolean> };

const base = { ios: appJson.expo.ios, plugins: appJson.expo.plugins } as Config;

function buildProperties(plugins: Config['plugins']): { android?: Record<string, unknown> } | undefined {
  const entry = plugins?.find((p) => Array.isArray(p) && p[0] === 'expo-build-properties');
  return Array.isArray(entry) ? (entry[1] as { android?: Record<string, unknown> }) : undefined;
}

describe('transport security (app.json / app.config.ts)', () => {
  it('app.json allows no cleartext traffic', () => {
    expect(appJson.expo.ios.infoPlist.NSAppTransportSecurity.NSAllowsArbitraryLoads).toBe(false);
    expect('usesCleartextTraffic' in appJson.expo.android).toBe(false);
    expect(buildProperties(base.plugins)?.android?.usesCleartextTraffic).toBeUndefined();
  });

  it('preview / production builds keep it off', () => {
    const out = withCleartextForDev(base, 'production');
    expect((out.ios?.infoPlist as Plist).NSAppTransportSecurity.NSAllowsArbitraryLoads).toBe(false);
    expect(buildProperties(out.plugins)?.android?.usesCleartextTraffic).toBeUndefined();
  });

  it('development builds may use http on the LAN (other keys kept)', () => {
    const out = withCleartextForDev(base, 'development');
    const plist = out.ios?.infoPlist as Plist;
    expect(plist.NSAppTransportSecurity).toEqual({ NSAllowsArbitraryLoads: true, NSAllowsLocalNetworking: true });
    expect(plist.NSMotionUsageDescription).toBe(appJson.expo.ios.infoPlist.NSMotionUsageDescription);
    expect(buildProperties(out.plugins)?.android).toEqual({ minSdkVersion: 26, usesCleartextTraffic: true });
    expect(out.plugins?.length).toBe(base.plugins?.length);
  });
});
