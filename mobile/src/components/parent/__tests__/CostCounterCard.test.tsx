import { Linking } from 'react-native';
import { fireEvent, render, screen } from '@testing-library/react-native';

import CostCounterCard from '@/components/parent/CostCounterCard';
import { i18n } from '@/i18n';
import { readCosts } from '@/modules/costs/costs';

const costs = {
  currency: 'EUR',
  days: 30,
  so_far: 1733,
  setup: 635,
  monthly: 99,
  yearly: 1192,
  minimum_of_large: false,
  source: 'PDSA',
  source_url: 'https://www.pdsa.org.uk/costs',
};

describe('CostCounterCard (M6-N01)', () => {
  beforeAll(async () => {
    await i18n.changeLanguage('en');
  });
  afterAll(async () => {
    await i18n.changeLanguage('sl');
  });

  it('shows the amounts as an estimate and opens the source', async () => {
    const openURL = jest.spyOn(Linking, 'openURL').mockResolvedValue(true);
    await render(<CostCounterCard costs={costs} />);
    expect(screen.getByText('at least ~1,733 €')).toBeTruthy();
    expect(screen.getByText('since your pet arrived (30 days)')).toBeTruthy();
    expect(screen.getByText('A year: ~1,192 €')).toBeTruthy();
    expect(screen.queryByTestId('costs-giant')).toBeNull();
    await fireEvent.press(screen.getByTestId('costs-source'));
    expect(openURL).toHaveBeenCalledWith(costs.source_url);
    openURL.mockRestore();
  });

  it('says that a giant dog costs more than the figure', async () => {
    await render(<CostCounterCard costs={{ ...costs, minimum_of_large: true }} />);
    expect(screen.getByTestId('costs-giant')).toBeTruthy();
  });

  it('renders nothing when the server sends nothing usable', async () => {
    await render(<CostCounterCard costs={null} />);
    expect(screen.queryByTestId('costs')).toBeNull();
    expect(readCosts(undefined)).toBeNull();
    expect(readCosts({ ...costs, currency: 'USD' })).toBeNull();
    expect(readCosts({ ...costs, monthly: 'x' })).toBeNull();
    expect(readCosts({ ...costs, source_url: 'javascript:alert(1)' })?.source_url).toBe('');
  });
});
