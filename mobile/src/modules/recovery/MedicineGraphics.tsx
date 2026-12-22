/**
 * Drawings of the medicine game (M6-V04): the pet's head and body from the side and the five
 * medicines — react-native-svg like `CatGraphics` (no AI media, no emoji). Both pets face left;
 * positions match `HEAD_TARGETS` / `BODY_ZONES` in `doseGame.ts` (viewBox 320 × 300).
 */

import Svg, { Circle, Ellipse, G, Line, Path, Rect } from 'react-native-svg';

import type { MedicineForm } from '@/modules/recovery/recovery';
import { BODY_ZONES, HEAD_TARGETS, STAGE } from '@/modules/recovery/doseGame';
import type { Species } from '@/modules/species/species';
import { mess, palette } from '@/theme';

export type HeadMood = 'calm' | 'away' | 'happy';

const coatOf = (cat: boolean) => (cat ? { fur: palette.n200, line: palette.n400, light: palette.n100 } : { fur: mess.clumpLight, line: mess.brown, light: mess.litter });

export interface PetDrawingProps {
  species: Species | null;
  width?: number | `${number}%`;
  height?: number | `${number}%`;
  testID?: string;
}

/** The head in profile. `away` = eyes shut (it saw the dropper), `happy` = a smile. */
export function PetHead({ species, mood = 'calm', width = '100%', height = '100%', testID }: PetDrawingProps & { mood?: HeadMood }) {
  const cat = species === 'cat';
  const c = coatOf(cat);
  const { eye } = HEAD_TARGETS;
  return (
    <Svg width={width} height={height} viewBox={`0 0 ${STAGE.width} ${STAGE.height}`} testID={testID}>
      <G stroke={c.line} strokeWidth={3} strokeLinejoin="round" strokeLinecap="round">
        {/* Neck */}
        <Path d="M172 190 C176 214 172 226 166 236 L276 236 C274 200 268 176 258 150 Z" fill={c.fur} />
        {cat && <Path d="M150 74 L160 18 L198 60 Z" fill={c.fur} />}
        {/* Skull */}
        <Ellipse cx={192} cy={126} rx={72} ry={70} fill={c.fur} />
        {/* Muzzle */}
        {cat ? <Ellipse cx={120} cy={166} rx={38} ry={32} fill={c.light} /> : <Path d="M140 118 C112 122 70 124 58 140 C48 156 58 190 92 198 C128 206 158 196 166 178 C174 152 164 124 140 118 Z" fill={c.light} />}
        {/* Ear */}
        {cat ? (
          <Path d="M190 78 L230 18 L258 116 Z" fill={c.light} />
        ) : (
          <Path d="M208 68 C236 54 266 76 268 116 C270 150 256 176 238 172 C218 166 204 110 208 68 Z" fill={mess.clump} />
        )}
        {/* Mouth */}
        <Path d={mood === 'happy' ? (cat ? 'M92 178 C104 194 126 194 140 180' : 'M68 170 C86 194 120 194 142 170') : cat ? 'M92 182 C106 189 124 189 138 182' : 'M66 174 C86 184 114 184 136 174'} fill="none" />
      </G>
      {/* Nose */}
      <Ellipse cx={cat ? 86 : 62} cy={cat ? 154 : 140} rx={cat ? 6 : 12} ry={cat ? 5 : 9} fill={palette.graphite} />
      {/* Eye */}
      {mood === 'calm' ? (
        <G>
          <Ellipse cx={eye.x} cy={eye.y} rx={12} ry={13} fill={cat ? palette.mint : palette.white} stroke={palette.graphite} strokeWidth={2} />
          <Circle cx={eye.x - 2} cy={eye.y + 1} r={cat ? 5 : 8} fill={palette.graphite} />
          <Circle cx={eye.x - 5} cy={eye.y - 3} r={2.5} fill={palette.white} />
        </G>
      ) : (
        <Path
          d={mood === 'happy' ? `M${eye.x - 13} ${eye.y + 4} Q${eye.x} ${eye.y - 12} ${eye.x + 13} ${eye.y + 4}` : `M${eye.x - 13} ${eye.y - 3} Q${eye.x} ${eye.y + 9} ${eye.x + 13} ${eye.y - 3}`}
          stroke={palette.graphite}
          strokeWidth={4}
          strokeLinecap="round"
          fill="none"
        />
      )}
    </Svg>
  );
}

/** The whole pet from the side; `parted` 0–1 opens the fur between the shoulder blades. */
export function PetBody({ species, parted = 0, width = '100%', height = '100%', testID }: PetDrawingProps & { parted?: number }) {
  const cat = species === 'cat';
  const c = coatOf(cat);
  const far = cat ? palette.n300 : mess.clump;
  const { shoulders } = BODY_ZONES;
  return (
    <Svg width={width} height={height} viewBox={`0 0 ${STAGE.width} ${STAGE.height}`} testID={testID}>
      <G stroke={c.line} strokeWidth={3} strokeLinejoin="round" strokeLinecap="round">
        {/* Tail */}
        <Path d={cat ? 'M250 120 C290 112 304 76 288 44' : 'M250 120 C276 112 290 92 290 68'} fill="none" strokeWidth={cat ? 17 : 19} />
        <Path d={cat ? 'M250 120 C290 112 304 76 288 44' : 'M250 120 C276 112 290 92 290 68'} fill="none" stroke={c.fur} strokeWidth={cat ? 11 : 13} />
        {/* Far legs */}
        <Rect x={138} y={164} width={20} height={58} rx={10} fill={far} />
        <Rect x={218} y={164} width={20} height={58} rx={10} fill={far} />
        {/* Body + neck */}
        <Path d="M92 60 C116 84 128 96 150 100 C190 104 232 98 252 114 C272 134 262 174 238 180 C200 188 160 190 132 180 C106 168 96 132 84 106 Z" fill={c.fur} />
        {/* Near legs */}
        <Rect x={118} y={160} width={22} height={66} rx={11} fill={c.fur} />
        <Rect x={236} y={156} width={22} height={70} rx={11} fill={c.fur} />
        {/* Head */}
        {cat && <Path d="M62 58 L64 26 L86 48 Z" fill={c.fur} />}
        <Circle cx={82} cy={80} r={33} fill={c.fur} />
        <Ellipse cx={cat ? 54 : 46} cy={92} rx={cat ? 14 : 24} ry={13} fill={c.light} />
        {cat ? <Path d="M84 50 L102 22 L112 62 Z" fill={c.light} /> : <Path d="M88 54 C106 50 118 70 114 98 C110 116 96 112 92 96 Z" fill={mess.clump} />}
      </G>
      <Ellipse cx={cat ? 42 : 25} cy={88} rx={cat ? 4 : 6} ry={cat ? 3 : 5} fill={palette.graphite} />
      <Circle cx={68} cy={76} r={4.5} fill={palette.graphite} />
      {/* The parting: bare skin between two tufts */}
      {parted > 0 && (
        <G opacity={0.35 + 0.65 * Math.min(1, parted)}>
          <Ellipse cx={shoulders.x} cy={shoulders.y + 4} rx={6 + 14 * Math.min(1, parted)} ry={8} fill={palette.dangerBorder} stroke={c.line} strokeWidth={2} />
          <Path d={`M${shoulders.x - 22} ${shoulders.y + 6} l-8 -14 M${shoulders.x - 14} ${shoulders.y - 2} l-6 -14 M${shoulders.x + 14} ${shoulders.y - 2} l6 -14 M${shoulders.x + 22} ${shoulders.y + 6} l8 -14`} stroke={c.line} strokeWidth={3} strokeLinecap="round" />
        </G>
      )}
    </Svg>
  );
}

/** Drawn size of each medicine in stage units (its middle is the item's position). */
export const ITEM_SIZE: Record<MedicineForm | 'treat', { width: number; height: number }> = {
  tablet: { width: 40, height: 40 },
  liquid: { width: 88, height: 34 },
  spot_on: { width: 34, height: 60 },
  ear_drops: { width: 40, height: 60 },
  eye_drops: { width: 30, height: 60 },
  treat: { width: 64, height: 44 },
};

/** The medicine; `left` 1 → 0 = how much is still inside. */
export function MedicineItem({ form, left = 1, scale = 1 }: { form: MedicineForm; left?: number; scale?: number }) {
  const { width, height } = ITEM_SIZE[form];
  const full = Math.max(0, Math.min(1, left));
  return (
    <Svg width={width * scale} height={height * scale} viewBox={`0 0 ${width} ${height}`}>
      {form === 'tablet' && (
        <G>
          <Circle cx={20} cy={20} r={15} fill={palette.white} stroke={palette.n400} strokeWidth={2} />
          <Line x1={10} y1={20} x2={30} y2={20} stroke={palette.n400} strokeWidth={2} />
        </G>
      )}
      {form === 'liquid' && (
        <G stroke={palette.n400} strokeWidth={2}>
          {/* Plunger moves in as it empties */}
          <Line x1={4 + 36 * (1 - full)} y1={17} x2={24 + 40 * (1 - full)} y2={17} stroke={palette.n300} strokeWidth={5} />
          <Line x1={4 + 36 * (1 - full)} y1={6} x2={4 + 36 * (1 - full)} y2={28} stroke={palette.n300} strokeWidth={5} strokeLinecap="round" />
          <Rect x={22} y={7} width={46} height={20} rx={4} fill={palette.white} fillOpacity={0.25} />
          <Rect x={24 + 42 * (1 - full)} y={9} width={42 * full} height={16} rx={3} fill={palette.warnDark} stroke="none" />
          <Rect x={68} y={13} width={18} height={8} rx={3} fill={palette.n200} />
        </G>
      )}
      {form === 'spot_on' && (
        <G stroke={palette.n400} strokeWidth={2} strokeLinejoin="round">
          <Path d="M5 4 L29 4 L27 36 L20 44 L20 58 L14 58 L14 44 L7 36 Z" fill={palette.white} fillOpacity={0.3} />
          <Path d={`M8 ${10 + 24 * (1 - full)} L26 ${10 + 24 * (1 - full)} L25 35 L19 42 L15 42 L9 35 Z`} fill={palette.mint} stroke="none" />
        </G>
      )}
      {form === 'ear_drops' && (
        <G stroke={palette.n400} strokeWidth={2} strokeLinejoin="round">
          <Rect x={4} y={3} width={32} height={34} rx={6} fill={palette.white} />
          <Rect x={4} y={13} width={32} height={13} fill={palette.mint} stroke="none" />
          <Path d="M11 37 L29 37 L22 58 L18 58 Z" fill={palette.n200} />
        </G>
      )}
      {form === 'eye_drops' && (
        <G stroke={palette.n400} strokeWidth={2} strokeLinejoin="round">
          <Path d="M8 14 C4 2 26 2 22 14 Z" fill={palette.mint} />
          <Rect x={6} y={14} width={18} height={7} rx={2} fill={palette.n200} />
          <Path d="M10 21 L20 21 L19 46 L16 58 L14 58 L11 46 Z" fill={palette.white} fillOpacity={0.35} />
        </G>
      )}
    </Svg>
  );
}

/** The treat the tablet hides in. */
export function TreatItem({ filled, scale = 1 }: { filled: boolean; scale?: number }) {
  const { width, height } = ITEM_SIZE.treat;
  return (
    <Svg width={width * scale} height={height * scale} viewBox={`0 0 ${width} ${height}`}>
      <G fill={mess.brown} stroke={mess.brownDeep} strokeWidth={2}>
        <Path d="M16 14 C8 2 -2 12 6 21 C-2 30 8 42 16 31 L48 31 C56 42 66 30 58 21 C66 12 56 2 48 14 Z" />
        {!filled && <Ellipse cx={32} cy={22} rx={13} ry={7} fill={mess.brownDeep} />}
      </G>
      {filled && <Ellipse cx={32} cy={22} rx={12} ry={6} fill={mess.clump} />}
    </Svg>
  );
}
