/**
 * MLC 2006 / STCW Work & Rest Hours Sliding-Window Validator.
 *
 * Each day consists of 48 half-hour slots:
 * - 1 = Rest
 * - 0 = Work
 *
 * Rules (MLC 2006 Standard A2.3):
 * 1. Minimum 10 hours (20 slots) of rest in ANY 24-hour period (sliding window).
 * 2. Hours of rest in any 24h period may be divided into no more than 2 periods,
 *    one of which shall be at least 6 hours (12 consecutive slots) in length.
 * 3. Minimum 77 hours (154 slots) of rest in ANY 7-day period (336 slots).
 */

export type SlotValue = 0 | 1;

export interface MlcViolation {
  rule: "MIN_10H_24H" | "MAX_2_PERIODS_24H" | "MIN_6H_BLOCK_24H" | "MIN_77H_7D";
  message: string;
  windowStartSlot: number;
  actualValue: number;
  requiredValue: number;
}

export interface MlcEvaluationResult {
  isCompliant: boolean;
  totalRestHours: number;
  totalWorkHours: number;
  violations: MlcViolation[];
}

export function validateDailyRestHours(
  todaySlots: number[],
  previousDaySlots: number[] = [],
  pastSixDaysSlots: number[][] = []
): MlcEvaluationResult {
  if (todaySlots.length !== 48) {
    throw new Error(`Expected 48 half-hour slots for today, got ${todaySlots.length}`);
  }

  const normalizedToday = todaySlots.map((v) => (v ? 1 : 0));
  const restSlotsToday = normalizedToday.reduce<number>((sum, v) => sum + v, 0);
  const totalRestHours = restSlotsToday * 0.5;
  const totalWorkHours = 24 - totalRestHours;

  const violations: MlcViolation[] = [];
  const seenRules = new Set<string>();

  // 1. Sliding 24-hour windows across [previousDay + today]
  const prev =
    previousDaySlots.length === 48 ? previousDaySlots.map((v) => (v ? 1 : 0)) : [];
  const timeline24 = [...prev, ...normalizedToday];
  const startIdx = prev.length === 48 ? 1 : 0;

  for (let i = startIdx; i <= timeline24.length - 48; i++) {
    const window48 = timeline24.slice(i, i + 48);
    const restCount = window48.reduce<number>((s, v) => s + v, 0);

    // Count contiguous rest blocks and find longest block
    let periods = 0;
    let longestBlock = 0;
    let currentBlock = 0;

    for (const slot of window48) {
      if (slot === 1) {
        if (currentBlock === 0) periods++;
        currentBlock++;
        if (currentBlock > longestBlock) longestBlock = currentBlock;
      } else {
        currentBlock = 0;
      }
    }

    if (restCount < 20 && !seenRules.has("MIN_10H_24H")) {
      seenRules.add("MIN_10H_24H");
      violations.push({
        rule: "MIN_10H_24H",
        message: `Only ${restCount * 0.5}h rest in a 24h sliding window (minimum 10h required).`,
        windowStartSlot: i,
        actualValue: restCount * 0.5,
        requiredValue: 10,
      });
    }

    if (periods > 2 && !seenRules.has("MAX_2_PERIODS_24H")) {
      seenRules.add("MAX_2_PERIODS_24H");
      violations.push({
        rule: "MAX_2_PERIODS_24H",
        message: `Rest split into ${periods} periods in a 24h window (maximum 2 periods allowed).`,
        windowStartSlot: i,
        actualValue: periods,
        requiredValue: 2,
      });
    }

    if (longestBlock < 12 && !seenRules.has("MIN_6H_BLOCK_24H")) {
      seenRules.add("MIN_6H_BLOCK_24H");
      violations.push({
        rule: "MIN_6H_BLOCK_24H",
        message: `Longest continuous rest block is ${longestBlock * 0.5}h (at least 6h continuous required).`,
        windowStartSlot: i,
        actualValue: longestBlock * 0.5,
        requiredValue: 6,
      });
    }
  }

  // 2. 7-day rolling check (if 6 previous days are provided)
  if (pastSixDaysSlots.length === 6 && pastSixDaysSlots.every((d) => d.length === 48)) {
    const sevenDayRestSlots =
      pastSixDaysSlots.reduce(
        (acc, day) => acc + day.reduce((s, v) => s + (v ? 1 : 0), 0),
        0
      ) + restSlotsToday;

    if (sevenDayRestSlots < 154) {
      violations.push({
        rule: "MIN_77H_7D",
        message: `7-day rolling rest is ${sevenDayRestSlots * 0.5}h (minimum 77h required).`,
        windowStartSlot: 0,
        actualValue: sevenDayRestSlots * 0.5,
        requiredValue: 77,
      });
    }
  }

  return {
    isCompliant: violations.length === 0,
    totalRestHours,
    totalWorkHours,
    violations,
  };
}
