<?php
/**
 * Kalendář opakovaných úkolů. Legenda: n číslo, s text, o objekt, a pole.
 * 2026-12-16 / 2.0.38 – zachování místního času, původního dne a časového pásma.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class Recurrence {
    /**
     * @param string $sPeriod Denní, týdenní, měsíční nebo roční opakování.
     * @param string $sZone Identifikátor časového pásma z prohlížeče.
     * @param ?int $nDue Unixový čas termínu.
     * @param string $sType Druh lístečku.
     * @return string Pravidlo s původním datem a hodinou, bez zápisu.
     */
    public static function build(string $sPeriod, string $sZone, ?int $nDue, string $sType): string {
        if ($sPeriod === '') {
            return '';
        }
        if ($sType !== 'task' || !$nDue || $nDue <= 0 || $nDue > 253402300799
            || !in_array($sPeriod, ['daily', 'weekly', 'monthly', 'yearly'], true)
            || !in_array($sZone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            throw new InvalidArgumentException('Invalid recurrence');
        }
        $oDue = (new DateTimeImmutable('@' . $nDue))->setTimezone(new DateTimeZone($sZone));
        return $sPeriod . '|' . $sZone . '|' . $oDue->format('m-d-H-i');
    }

    /**
     * @param string $sRule Uložené pravidlo s kalendářní kotvou.
     * @param int $nDue Dosavadní termín.
     * @param int $nNow Okamžik dokončení.
     * @return int První další termín po obou časech, bez změny databáze.
     */
    public static function next(string $sRule, int $nDue, int $nNow): int {
        [$sPeriod, $sZone, $sAnchor] = explode('|', $sRule);
        [$nMonth, $nDay, $nHour, $nMinute] = array_map('intval', explode('-', $sAnchor));
        $oZone = new DateTimeZone($sZone);
        $oDue = (new DateTimeImmutable('@' . $nDue))->setTimezone($oZone);
        $nAfter = max($nDue, $nNow);
        $oBase = (new DateTimeImmutable('@' . $nAfter))->setTimezone($oZone);
        for ($nOffset = 0; $nOffset <= 2; ++$nOffset) {
            $nYear = (int)$oBase->format('Y');
            if ($sPeriod === 'yearly' || $sPeriod === 'monthly') {
                $oFirst = $sPeriod === 'yearly'
                    ? $oBase->setDate($nYear + $nOffset, $nMonth, 1)
                    : $oBase->modify('first day of this month')->modify("+$nOffset months");
                $oDate = $oFirst->setDate((int)$oFirst->format('Y'), (int)$oFirst->format('m'), min($nDay, (int)$oFirst->format('t')));
            } else {
                $nDays = $sPeriod === 'weekly'
                    ? ((int)$oDue->format('N') - (int)$oBase->format('N') + 7) % 7 + 7 * $nOffset
                    : $nOffset;
                $oDate = $oBase->modify("+$nDays days");
            }
            $nNext = $oDate->setTime($nHour, $nMinute)->getTimestamp();
            if ($nNext > $nAfter) {
                return $nNext;
            }
        }
        throw new InvalidArgumentException('Invalid recurrence');
    }
}
