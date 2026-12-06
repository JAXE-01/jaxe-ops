<?php
class TogoleseEditorialCalendar {
    public static function suggestions(string $month): array {
        if (!preg_match('/^(\d{4})-(\d{2})$/D', $month, $match)) return [];
        $year = (int) $match[1];
        $monthNumber = (int) $match[2];
        if ($monthNumber < 1 || $monthNumber > 12) return [];

        $events = [
            1 => ['1er janvier — Nouvel An et vœux; 13 janvier — Fête de la Libération; 24 janvier — Journée internationale de l’éducation'],
            2 => ['14 février — Saint-Valentin (offre, relation client, attention aux proches)'],
            3 => ['8 mars — Journée internationale des droits des femmes; 22 mars — Journée mondiale de l’eau'],
            4 => ['22 avril — Jour de la Terre; 27 avril — Fête de l’Indépendance du Togo'],
            5 => ['1er mai — Fête du Travail; mai — Fête des Mères (date variable selon le calendrier annuel); 25 mai — Journée de l’Afrique'],
            6 => ['1er juin — Journée nationale de l’Arbre et Journée de l’enfance; 5 juin — Journée mondiale de l’environnement; 16 juin — Journée de l’enfant africain; juin — Fête des Pères (date variable); 21 juin — Journée des Martyrs'],
            7 => ['11 juillet — Journée mondiale de la population; juillet — Évala et Akpéma en pays Kabyè; Foire Made in Togo (dates annuelles à confirmer)'],
            8 => ['12 août — Journée internationale de la jeunesse; 15 août — Assomption; fêtes traditionnelles à vérifier localement : Ayiza, Hogbezan, Adzinoukouzan'],
            9 => ['8 septembre — Journée internationale de l’alphabétisation; 21 septembre — Journée internationale de la paix; rentrée scolaire (généralement en septembre, date officielle à confirmer); fêtes traditionnelles à vérifier : Agbogbozan, Odon-Itsu, D’pontr, Épé-Ékpé'],
            10 => ['5 octobre — Journée mondiale des enseignants; rentrée universitaire (calendrier annuel et dates propres à chaque établissement); Octobre Rose — sensibilisation au dépistage du cancer du sein'],
            11 => ['1er novembre — Toussaint; 20 novembre — Journée mondiale de l’enfance; novembre — Foire Internationale de Lomé (dates annuelles à confirmer); Black Friday (date variable)'],
            12 => ['3 décembre — Journée internationale des personnes handicapées; 10 décembre — Journée des droits de l’homme; Foire Internationale de Lomé (peut se poursuivre en décembre, dates à confirmer); 25 décembre — Noël; 31 décembre — Saint-Sylvestre'],
        ];
        $suggestions = $events[$monthNumber] ?? [];

        foreach (self::christianMovableEvents($year) as $event) {
            if ((int) $event['month'] === $monthNumber) $suggestions[] = $event['label'];
        }
        foreach (self::islamicMovableEvents($year) as $event) {
            if ((int) $event['month'] === $monthNumber) $suggestions[] = $event['label'];
        }

        $suggestions[] = 'Rappel : choisir uniquement les événements pertinents pour le client et son secteur; confirmer les fêtes mobiles et les dates annuelles auprès des sources locales avant publication.';
        return array_values(array_unique($suggestions));
    }

    private static function christianMovableEvents(int $year): array {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $easterMonth = intdiv($h + $l - 7 * $m + 114, 31);
        $easterDay = (($h + $l - 7 * $m + 114) % 31) + 1;
        $easter = gmmktime(12, 0, 0, $easterMonth, $easterDay, $year);
        $events = [];
        foreach ([
            [1, 'Lundi de Pâques'],
            [39, 'Ascension'],
            [50, 'Lundi de Pentecôte'],
        ] as [$offset, $label]) {
            $timestamp = strtotime('+' . $offset . ' days', $easter);
            $events[] = ['month' => (int) gmdate('n', $timestamp), 'label' => $label . ' (date mobile)'];
        }
        return $events;
    }

    private static function islamicMovableEvents(int $year): array {
        $approximateHijriYear = (int) floor(($year - 622) * 33 / 32);
        $events = [];
        for ($hijriYear = $approximateHijriYear - 1; $hijriYear <= $approximateHijriYear + 1; $hijriYear++) {
            $ramadan = self::islamicCivilDate($hijriYear, 9, 1);
            $fitr = self::islamicCivilDate($hijriYear, 10, 1);
            $sacrifice = self::islamicCivilDate($hijriYear, 12, 10);
            $ramadanMonthIndex = $ramadan['year'] * 12 + $ramadan['month'];
            $fitrMonthIndex = $fitr['year'] * 12 + $fitr['month'];
            for ($month = 1; $month <= 12; $month++) {
                $monthIndex = $year * 12 + $month;
                if ($monthIndex >= $ramadanMonthIndex && $monthIndex <= $fitrMonthIndex) {
                    $events[] = ['month' => $month, 'label' => 'Ramadan (période estimée; vérifier le calendrier lunaire local)'];
                }
            }
            if ($fitr['year'] === $year) $events[] = ['month' => $fitr['month'], 'label' => 'Aïd el-Fitr (date mobile, à confirmer)'];
            if ($sacrifice['year'] === $year) $events[] = ['month' => $sacrifice['month'], 'label' => 'Aïd el-Kébir / Tabaski (date mobile, à confirmer)'];
        }
        return $events;
    }

    private static function islamicCivilDate(int $year, int $month, int $day): array {
        $julianDay = (int) floor($day + ceil(29.5 * ($month - 1)) + ($year - 1) * 354
            + floor((3 + 11 * $year) / 30) + 1948439.5 - 1);
        $a = $julianDay + 32044;
        $b = intdiv(4 * $a + 3, 146097);
        $c = $a - intdiv(146097 * $b, 4);
        $d = intdiv(4 * $c + 3, 1461);
        $e = $c - intdiv(1461 * $d, 4);
        $m = intdiv(5 * $e + 2, 153);
        $gregorianDay = $e - intdiv(153 * $m + 2, 5) + 1;
        $gregorianMonth = $m + 3 - 12 * intdiv($m, 10);
        $gregorianYear = 100 * $b + $d - 4800 + intdiv($m, 10);
        return ['year' => $gregorianYear, 'month' => $gregorianMonth, 'day' => $gregorianDay];
    }
}
