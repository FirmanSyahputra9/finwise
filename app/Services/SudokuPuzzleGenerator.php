<?php

namespace App\Services;

class SudokuPuzzleGenerator
{
    /** @return array{puzzle: array<int, int>, solution: array<int, int>} */
    public function generate(int $size, int $boxRows, int $boxColumns, int $blankTarget): array
    {
        abort_unless(
            $size >= 4 && $size <= 20
            && $size === $boxRows * $boxColumns
            && $size % $boxRows === 0
            && $size % $boxColumns === 0
            && $blankTarget > 0 && $blankTarget < $size * $size,
            422,
        );

        $digitMap = range(1, $size);
        shuffle($digitMap);
        $rows = $this->permutedGroups($size, $boxRows);
        $columns = $this->permutedGroups($size, $boxColumns);
        $solution = [];

        for ($row = 0; $row < $size; $row++) {
            for ($column = 0; $column < $size; $column++) {
                $sourceRow = $rows[$row];
                $sourceColumn = $columns[$column];
                $digit = (($sourceRow * $boxColumns + intdiv($sourceRow, $boxRows) + $sourceColumn) % $size);
                $solution[] = $digitMap[$digit];
            }
        }

        $puzzle = $solution;
        $positions = range(0, $size * $size - 1);
        shuffle($positions);
        $blanks = 0;

        foreach ($positions as $position) {
            if ($blanks >= $blankTarget) {
                break;
            }

            $puzzle[$position] = 0;
            if ($this->countSolutions($puzzle, $size, $boxRows, $boxColumns, 2) === 1) {
                $blanks++;
            } else {
                $puzzle[$position] = $solution[$position];
            }
        }

        return ['puzzle' => $puzzle, 'solution' => $solution];
    }

    /** @return array<int, int> */
    private function permutedGroups(int $size, int $groupSize): array
    {
        $groups = range(0, intdiv($size, $groupSize) - 1);
        shuffle($groups);
        $indexes = [];

        foreach ($groups as $group) {
            $withinGroup = range(0, $groupSize - 1);
            shuffle($withinGroup);
            foreach ($withinGroup as $offset) {
                $indexes[] = $group * $groupSize + $offset;
            }
        }

        return $indexes;
    }

    /** @param array<int, int> $board */
    private function countSolutions(array &$board, int $size, int $boxRows, int $boxColumns, int $limit): int
    {
        $rowMasks = array_fill(0, $size, 0);
        $columnMasks = array_fill(0, $size, 0);
        $boxMasks = array_fill(0, $size, 0);
        $emptyCount = 0;
        $boxColumnCount = intdiv($size, $boxColumns);

        foreach ($board as $position => $digit) {
            $row = intdiv($position, $size);
            $column = $position % $size;
            $box = intdiv($row, $boxRows) * $boxColumnCount + intdiv($column, $boxColumns);
            if ($digit === 0) {
                $emptyCount++;

                continue;
            }

            $bit = 1 << $digit;
            $rowMasks[$row] |= $bit;
            $columnMasks[$column] |= $bit;
            $boxMasks[$box] |= $bit;
        }

        if ($emptyCount === 0) {
            return 1;
        }

        $bestPosition = -1;
        $bestCandidates = 0;
        $bestCount = $size + 1;
        $allDigitsMask = (1 << ($size + 1)) - 2;

        for ($position = 0; $position < $size * $size; $position++) {
            if ($board[$position] !== 0) {
                continue;
            }

            $row = intdiv($position, $size);
            $column = $position % $size;
            $box = intdiv($row, $boxRows) * $boxColumnCount + intdiv($column, $boxColumns);
            $candidates = $allDigitsMask & ~($rowMasks[$row] | $columnMasks[$column] | $boxMasks[$box]);
            $count = substr_count(decbin($candidates), '1');
            if ($count === 0) {
                return 0;
            }
            if ($count < $bestCount) {
                $bestPosition = $position;
                $bestCandidates = $candidates;
                $bestCount = $count;
                if ($count === 1) {
                    break;
                }
            }
        }

        $solutions = 0;
        for ($digit = 1; $digit <= $size; $digit++) {
            $bit = 1 << $digit;
            if (($bestCandidates & $bit) === 0) {
                continue;
            }

            $board[$bestPosition] = $digit;
            $solutions += $this->countSolutions($board, $size, $boxRows, $boxColumns, $limit - $solutions);
            $board[$bestPosition] = 0;
            if ($solutions >= $limit) {
                return $solutions;
            }
        }

        return $solutions;
    }
}
