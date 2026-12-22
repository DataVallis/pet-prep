/**
 * Manual mock of expo-notifications (M3-02) — the native module doesn't exist in Jest.
 * Default: permission undetermined (askable), token resolves, listeners return a
 * removable subscription. Tests override per case with `jest.mocked(...)`.
 */

export enum AndroidImportance {
  UNKNOWN = 0,
  UNSPECIFIED = 1,
  NONE = 2,
  MIN = 3,
  LOW = 4,
  DEFAULT = 5,
  HIGH = 6,
  MAX = 7,
}

export enum AndroidNotificationVisibility {
  UNKNOWN = 0,
  PUBLIC = 1,
  PRIVATE = 2,
  SECRET = 3,
}

export enum IosAuthorizationStatus {
  NOT_DETERMINED = 0,
  DENIED = 1,
  AUTHORIZED = 2,
  PROVISIONAL = 3,
  EPHEMERAL = 4,
}

const undetermined = { status: 'undetermined', granted: false, canAskAgain: true, expires: 'never' };

export const getPermissionsAsync = jest.fn(() => Promise.resolve({ ...undetermined }));
export const requestPermissionsAsync = jest.fn(() =>
  Promise.resolve({ status: 'granted', granted: true, canAskAgain: true, expires: 'never' }),
);
export const getExpoPushTokenAsync = jest.fn(() =>
  Promise.resolve({ type: 'expo', data: 'ExponentPushToken[test-token-0000000000]' }),
);
export const setNotificationChannelAsync = jest.fn(() => Promise.resolve(null));
export const setNotificationHandler = jest.fn();
export const addPushTokenListener = jest.fn(() => ({ remove: jest.fn() }));
export const addNotificationResponseReceivedListener = jest.fn(() => ({ remove: jest.fn() }));
export const addNotificationReceivedListener = jest.fn(() => ({ remove: jest.fn() }));
export const getLastNotificationResponseAsync = jest.fn(() => Promise.resolve(null));
export const clearLastNotificationResponseAsync = jest.fn(() => Promise.resolve());

export const getPresentedNotificationsAsync = jest.fn((): Promise<unknown[]> => Promise.resolve([]));
export const dismissNotificationAsync = jest.fn((_identifier: string) => Promise.resolve());

// M3-03 local meal reminders: an in-memory OS schedule (tests read / reset it).
export enum SchedulableTriggerInputTypes {
  CALENDAR = 'calendar',
  DAILY = 'daily',
  WEEKLY = 'weekly',
  MONTHLY = 'monthly',
  YEARLY = 'yearly',
  DATE = 'date',
  TIME_INTERVAL = 'timeInterval',
}

interface ScheduledRequest {
  identifier: string;
  content: Record<string, unknown>;
  trigger: Record<string, unknown>;
}

export const scheduledForTests = new Map<string, ScheduledRequest>();

export const scheduleNotificationAsync = jest.fn((request: ScheduledRequest) => {
  scheduledForTests.set(request.identifier, request);
  return Promise.resolve(request.identifier);
});
export const getAllScheduledNotificationsAsync = jest.fn(() => Promise.resolve([...scheduledForTests.values()]));
export const cancelScheduledNotificationAsync = jest.fn((identifier: string) => {
  scheduledForTests.delete(identifier);
  return Promise.resolve();
});
