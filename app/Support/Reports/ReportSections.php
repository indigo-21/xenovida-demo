<?php

namespace App\Support\Reports;

/**
 * The report sections that carry a clinician "YOUR DATA" narrative, in report order.
 * Sections 1 (overview) and 13 (data summary) have none; 14 holds the final recommendations.
 * Each section stores a single narrative in profilee_report_sections.clinician_notes.
 */
class ReportSections
{
    public const PROMPT = 'Interpretation, clinical observations, recommendations, advice, follow-up notes and areas of concern, in one narrative.';

    /** key => [number, title, prompt shown above the textarea] */
    public const SECTIONS = [
        'body_composition' => [2, 'Anthropometrics & Body Composition', self::PROMPT],
        'body_distribution' => [3, 'Body Distribution', self::PROMPT],
        'segmental' => [4, 'Segmental Analysis', self::PROMPT],
        'water' => [5, 'Water Distribution & Cellular Integrity', self::PROMPT],
        'blood_pressure' => [6, 'Blood Pressure', self::PROMPT],
        'lipids' => [6, 'Lipids', self::PROMPT],
        'heart_age' => [7, 'Healthy Ageing (Heart Age)', self::PROMPT],
        'metabolic_age' => [8, 'Healthy Ageing (Metabolic Age)', self::PROMPT],
        'diabetes_risk' => [9, 'Diabetes Risk', self::PROMPT],
        'behaviours' => [10, 'Behaviours', self::PROMPT],
        'physical_activity' => [11, 'Physical Activity (GPPAQ)', self::PROMPT],
        'diet' => [12, 'Diet Assessment', self::PROMPT],
        'recommendations' => [14, 'Recommendations', 'Final recommendations, summary notes, care plan and suggested actions.'],
    ];

    public const MAX_LENGTH = 10000;

    public const MAX_SUMMARY_ROWS = 50;

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::SECTIONS);
    }

    public static function title(string $key): string
    {
        return self::SECTIONS[$key][1];
    }

    public static function prompt(string $key): string
    {
        return self::SECTIONS[$key][2];
    }
}
