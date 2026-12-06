/**
 * M2-07: once the child's pet went to the shelter, the card offers a fresh start.
 */
import { fireEvent, render, screen } from '@testing-library/react-native';

import ChildOverviewCard, { CHILD_CARD_STRINGS as S } from '@/components/parent/ChildOverviewCard';
import { normalizePet } from '@/modules/family/family';
import { makeFamilyPet, makeScoredChild } from '@/test-utils/fixtures';

const TZ = 'Europe/Ljubljana';

describe('ChildOverviewCard — new pet after game over', () => {
  it('offers »Izberi novega ljubljenčka« for a pet at the shelter', () => {
    const child = makeScoredChild();
    const onRestart = jest.fn();
    render(
      <ChildOverviewCard
        child={child}
        pet={normalizePet(makeFamilyPet({ is_active: false, is_game_over: true }))}
        timezone={TZ}
        onOpen={jest.fn()}
        onChildPin={jest.fn()}
        onRestart={onRestart}
      />,
    );

    expect(screen.getByTestId(`child-restart-${child.id}`)).toHaveTextContent(S.restartHint(child.name), { exact: false });
    fireEvent.press(screen.getByTestId(`child-restart-button-${child.id}`));
    expect(onRestart).toHaveBeenCalledWith(child);
  });

  it('shows nothing for an active pet', () => {
    const child = makeScoredChild();
    render(<ChildOverviewCard child={child} pet={normalizePet(makeFamilyPet())} timezone={TZ} onOpen={jest.fn()} onChildPin={jest.fn()} onRestart={jest.fn()} />);
    expect(screen.queryByTestId(`child-restart-${child.id}`)).toBeNull();
  });
});
