<?php

namespace App\Support\Questionnaires;

use InvalidArgumentException;

/**
 * Declarative definitions for the four profilee questionnaires.
 *
 * Question shape:
 *   key       string   answer key (dot notation allowed for nested answers, e.g. goals.weight)
 *   label     string
 *   type      radio | checkbox | select | textarea | text | number | rank | note
 *   options   list<array{value:string,label:string,scores?:array{0:int,1:int,2:int}}>
 *   required  bool     applies only while the question is visible (default true)
 *   show_if   array    ['key'=>..., 'in'=>[...]] | ['key'=>..., 'contains'=>...] | ['key'=>..., 'filled'=>true]
 *   default_from  string  profilee attribute used to prefill the answer
 */
class QuestionnaireDefinitions
{
    public const TYPES = [
        'initial' => 'Initial Questionnaire',
        'ghlq' => 'General Health & Lifestyle (GHLQ)',
        'diet' => 'Diet Questionnaire',
        'gppaq' => 'Physical Activity (GPPAQ)',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function get(string $type): array
    {
        return match ($type) {
            'initial' => self::initial(),
            'ghlq' => self::ghlq(),
            'diet' => self::diet(),
            'gppaq' => self::gppaq(),
            default => throw new InvalidArgumentException("Unknown questionnaire [{$type}]"),
        };
    }

    // ------------------------------------------------------------------ helpers

    /** @param array<string, string> $map value => label */
    private static function opts(array $map): array
    {
        $out = [];
        foreach ($map as $value => $label) {
            $out[] = ['value' => (string) $value, 'label' => $label];
        }

        return $out;
    }

    /** @param list<string> $labels  value = list position (0, 1, 2...) */
    private static function positional(array $labels): array
    {
        $out = [];
        foreach ($labels as $i => $label) {
            $out[] = ['value' => (string) $i, 'label' => $label];
        }

        return $out;
    }

    /** @param list<array{0:string,1:int,2:int,3:int}> $rows [label, diet, carbohydrate, inflammation] */
    private static function scored(array $rows): array
    {
        $out = [];
        foreach ($rows as $i => [$label, $d, $c, $inf]) {
            $out[] = ['value' => (string) $i, 'label' => $label, 'scores' => [$d, $c, $inf]];
        }

        return $out;
    }

    private static function q(string $key, string $label, string $type, array $extra = []): array
    {
        // array_merge (not +) so an explicit 'required' => false in $extra wins over the default.
        return array_merge(['key' => $key, 'label' => $label, 'type' => $type, 'required' => true], $extra);
    }

    private static function yesNo(string $key, string $label, array $extra = []): array
    {
        return self::q($key, $label, 'radio', ['options' => self::opts(['yes' => 'Yes', 'no' => 'No'])] + $extra);
    }

    // ------------------------------------------------------------------ initial

    private static function initial(): array
    {
        return [
            'key' => 'initial',
            'title' => self::TYPES['initial'],
            'sections' => [
                [
                    'title' => 'Why Are You Interested in a Health Check?',
                    'questions' => [
                        self::q('interest', 'Select all that apply', 'checkbox', [
                            'options' => self::opts([
                                'find_out_about_myself' => 'I want to find out about myself',
                                'improve_health' => 'To improve my health',
                                'cardiovascular_age' => 'My health risks and cardiovascular age',
                                'improve_sleep' => 'To improve my sleep',
                                'ageing' => 'How well I am ageing',
                                'hormones' => 'Whether my hormones are in balance',
                                'metabolic_age' => 'My metabolic age',
                                'fat_and_muscle' => 'The amount of fat and muscle I have',
                                'visceral_fat' => 'My visceral fat score',
                                'energy_utilisation' => 'My energy utilisation',
                                'weight_gain' => 'Why I struggle with weight gain',
                                'lifestyle_impact' => 'What impact my lifestyle is having on my health',
                                'diet_impact' => 'What impact my diet is having on my health',
                                'stress_coping' => 'Coping strategies; how to manage stress',
                                'other' => 'Other',
                            ]),
                        ]),
                        self::q('interest_other', 'Other (please specify)', 'textarea', [
                            'required' => true,
                            'show_if' => ['key' => 'interest', 'contains' => 'other'],
                        ]),
                    ],
                ],
                [
                    'title' => 'Do You Suffer From Any of the Following?',
                    'questions' => [
                        self::q('suffer', 'Select all that apply', 'checkbox', [
                            'required' => false,
                            'options' => self::opts([
                                'chronic_conditions' => 'Chronic health conditions',
                                'fatigue' => 'Fatigue, low energy levels or alertness',
                                'weight_problems' => 'Ongoing problems with your weight',
                                'stress_anxiety' => 'Suffering with stress and anxiety',
                                'chronic_pain' => 'Chronic pain',
                                'run_down' => 'General feeling of being run down, not as healthy as you would like',
                                'poor_skin' => 'Poor skin condition',
                                'poor_appetite_control' => 'Poor appetite control, feeling hungry most of the time',
                                'poor_sleep' => 'Poor sleep',
                                'food_intolerance' => 'Food intolerance or issues with your diet',
                                'other' => 'Other',
                            ]),
                        ]),
                        self::q('suffer_other', 'Other (please specify)', 'textarea', [
                            'show_if' => ['key' => 'suffer', 'contains' => 'other'],
                        ]),
                    ],
                ],
            ],
        ];
    }

    // --------------------------------------------------------------------- ghlq

    private static function ghlq(): array
    {
        $medicalYou = fn (string $key, string $label) => [
            self::q($key, $label, 'radio', ['options' => self::opts(['yes' => 'Yes', 'no' => 'No', 'dont_know' => "Don't Know"])]),
            self::q("{$key}_medication", 'Medication', 'textarea', ['required' => false, 'show_if' => ['key' => $key, 'in' => ['yes']]]),
            self::q("{$key}_lifestyle_change", 'Lifestyle Change', 'textarea', ['required' => false, 'show_if' => ['key' => $key, 'in' => ['yes']]]),
            self::q("{$key}_psychological_interventions", 'Psychological Interventions', 'textarea', ['required' => false, 'show_if' => ['key' => $key, 'in' => ['yes']]]),
        ];
        $medicalFamily = fn (string $key, string $label) => [
            self::q($key, $label, 'radio', ['options' => self::opts(['yes' => 'Yes', 'no' => 'No', 'dont_know' => "Don't Know"])]),
        ];

        $ethnic = [
            'Any other', 'Any other Asian background', 'Any other Black background', 'Any other Mixed background',
            'Any other White background', 'Asian or Asian British - Bangladeshi', 'Asian or Asian British - Indian',
            'Asian or Asian British - Pakistani', 'Black or Black British - African', 'Black or Black British - Caribbean',
            'Chinese', 'Hispanic', 'Mixed - White & Asian', 'Mixed - White & Black African',
            'Mixed - White & Black Carribean', 'White - British', 'White - Irish',
        ];

        $poorReason = 'Please give a reason why it is Poor or Fairly Poor';
        $scale = self::opts(['very_good' => 'Very Good', 'fairly_good' => 'Fairly Good', 'fairly_poor' => 'Fairly Poor', 'poor' => 'Poor']);

        return [
            'key' => 'ghlq',
            'title' => self::TYPES['ghlq'],
            'sections' => [
                [
                    'title' => 'Section A: Personal Details',
                    'questions' => [
                        self::q('gender_at_birth', 'Gender at Birth', 'radio', [
                            'options' => self::opts(['Male' => 'Male', 'Female' => 'Female']),
                            'default_from' => 'gender',
                            'help' => 'Pre-filled from the Profilee record. You may change it for this questionnaire.',
                        ]),
                        self::yesNo('post_menopause', 'Do you consider that you are post menopause?', [
                            'show_if' => ['key' => 'gender_at_birth', 'in' => ['Female']],
                        ]),
                        self::q('ethnic_group', 'What is your ethnic group?', 'select', [
                            'options' => self::opts(array_combine($ethnic, $ethnic)),
                        ]),
                        self::yesNo('gp_registered', 'Are you registered with a GP (General Practitioner)?'),
                    ],
                ],
                [
                    'title' => 'Section B: Medical History',
                    'intro' => 'This section asks questions about your medical history and that of your immediate family (children, brothers, sisters, parents and grandparents). Please tick the appropriate box to answer Yes or No to each question and give additional information about treatments you are having. If \'Yes\', please give additional information about yourself (not your family) and indicate whether you are currently receiving treatment for the condition.',
                    'questions' => array_merge(
                        $medicalYou('mh_diabetes_you', 'Raised Sugar (Diabetes / abnormal blood or urine test) — You'),
                        $medicalFamily('mh_diabetes_family', 'Raised Sugar — Parent/Brother/Sister/Child with Diabetes'),
                        $medicalYou('mh_hypoglycaemia_you', 'Low Sugar (Hypoglycaemia) — You'),
                        $medicalYou('mh_bp_you', 'Raised Blood Pressure — You'),
                        $medicalFamily('mh_bp_family', 'Raised Blood Pressure — Family Member'),
                        $medicalYou('mh_lipids_you', 'Raised Lipids (High cholesterol / triglycerides) — You'),
                        $medicalFamily('mh_lipids_family', 'Raised Lipids — Family Member'),
                        $medicalYou('mh_cardiac_you', 'Heart Attack, Angina, Stroke or TIA — You'),
                        $medicalFamily('mh_cardiac_father', 'Heart Attack or Angina Before Age 60 — Father'),
                        $medicalFamily('mh_cardiac_mother', 'Heart Attack or Angina Before Age 60 — Mother'),
                        $medicalYou('mh_af_you', 'Atrial Fibrillation — You'),
                        $medicalYou('mh_glandular_you', 'Glandular Disorders — You'),
                        $medicalFamily('mh_glandular_family', 'Glandular Disorders — Family Member'),
                        $medicalYou('mh_psychological_you', 'Psychological Problems — You'),
                        $medicalYou('mh_kidney_you', 'Chronic Kidney Disease — You'),
                        $medicalYou('mh_rheumatoid_you', 'Rheumatoid Arthritis — You'),
                        [self::yesNo('mh_other_long_term', 'Do you suffer from any other long-term medical condition, even if not currently treated?')],
                    ),
                ],
                [
                    'title' => 'Section C: General Health & Lifestyle',
                    'questions' => [
                        self::q('smoke', '9. Do you smoke?', 'radio', ['options' => self::opts(['yes' => 'Yes', 'never' => 'No (Never Smoked)', 'stopped' => 'No (Stop Smoking)'])]),
                        self::q('cigarettes_per_day', '9a. Cigarettes per day', 'number', ['min' => 0, 'max' => 100, 'show_if' => ['key' => 'smoke', 'in' => ['yes']]]),
                        self::yesNo('vape', '10. Do you vape?'),
                        self::yesNo('alcohol', '11. Do you drink alcohol?'),
                        self::q('general_health', '12. General Health Over the Past Month', 'radio', ['options' => $scale]),
                        self::q('general_health_reason', 'Reason for Poor/Fairly Poor Health', 'textarea', [
                            'placeholder' => $poorReason,
                            'show_if' => ['key' => 'general_health', 'in' => ['fairly_poor', 'poor']],
                        ]),
                        self::q('sleep_quality', '13. Sleep Quality Over the Past Month', 'radio', ['options' => $scale]),
                        self::q('sleep_quality_reason', 'Reason for Poor/Fairly Poor Sleep', 'textarea', [
                            'placeholder' => $poorReason,
                            'show_if' => ['key' => 'sleep_quality', 'in' => ['fairly_poor', 'poor']],
                        ]),
                        self::q('sleep_factors', '13a. Contributing Factor', 'checkbox', [
                            'required' => false,
                            'options' => self::opts([
                                'shift_worker' => 'Shift Worker',
                                'international_travel' => 'International Travel',
                                'young_children' => 'Baby / Young Children',
                                'toilet_visits' => 'Frequent Toilet Visits',
                                'stress' => 'Stress',
                                'overactive_mind' => 'Overactive Mind',
                            ]),
                        ]),
                        self::yesNo('stress_work', '14. Frequently suffer stress at work?'),
                        self::yesNo('stress_home', '15. Frequently suffer stress outside work / at home?'),
                        self::yesNo('isolated', '16. Often feel isolated or lonely?'),
                        self::q('menopause_issues', '17. If going through menopause, experiencing issues?', 'radio', ['options' => self::opts(['yes' => 'Yes', 'no' => 'No', 'na' => 'N/a'])]),
                        self::yesNo('regular_treatments', '18. Are you taking any regular oral or injectable treatments?'),
                        self::yesNo('supplements', '19. Are you taking any dietary supplements?'),
                        self::q('goals', '20. Please rank in order of importance (1 high, 3 low) from the list below, the 3 most important things you would like to achieve:', 'rank', [
                            'options' => self::opts([
                                'find_out' => 'To find out about myself',
                                'health_issues' => 'Improve specific health issues',
                                'weight_change' => 'Achieve and maintain body weight change',
                                'energy' => 'Increase my energy levels',
                                'diet' => 'Improve my diet',
                                'fitness' => 'Improve my fitness',
                                'stress' => 'Improve my stress management',
                                'general_health' => 'Improve my general health',
                                'age_healthily' => 'Age healthily',
                                'appearance' => 'Improve my appearance',
                                'life_balance' => 'Improve my life balance',
                                'sleep' => 'Improve my sleep',
                                'confidence' => 'Improve my confidence',
                                'menopause' => 'Help with issues associated with the menopause',
                            ]),
                        ]),
                        self::q('goal_health_issues_detail', 'Please Specify', 'textarea', [
                            'show_if' => ['key' => 'goals.health_issues', 'filled' => true],
                        ]),
                        self::q('goal_weight_change_kg', 'How Many KG Would You Like to Lose/Gain?', 'number', [
                            'min' => 0, 'max' => 500, 'step' => '0.1',
                            'show_if' => ['key' => 'goals.weight_change', 'filled' => true],
                        ]),
                    ],
                ],
            ],
        ];
    }

    // --------------------------------------------------------------------- diet

    private static function diet(): array
    {
        $freq = fn (array $s) => self::scored([
            ['everyday or most days', ...$s[0]], ['once or twice weekly', ...$s[1]],
            ['once or twice monthly', ...$s[2]], ['rarely or never', ...$s[3]],
        ]);
        $everyOrMost = fn (array $s) => self::scored([
            ['every or most days', ...$s[0]], ['once or twice weekly', ...$s[1]],
            ['once or twice monthly', ...$s[2]], ['rarely or never', ...$s[3]],
        ]);

        $questions = [
            ['How many teaspoons of sugar do you add to your food and drink daily?', 'radio', self::scored([['5 or more', 1, 0, 0], ['3-4', 2, 1, 0], ['1-2', 3, 2, 0], ['0', 4, 4, 0]])],
            ['Do you use artificial sweeteners in your food or drink?', 'radio', self::scored([['Yes', 1, 0, 0], ['No', 4, 0, 4]])],
            ['How many cups of caffeinated teas/coffees do you drink daily?', 'radio', self::scored([['4 or more', 1, 0, 0], ['2-3', 2, 0, 0], ['1', 3, 0, 0], ['<1', 4, 0, 0]])],
            ['Estimate your alcohol consumption. How often do you drink the equivalent of one glass (175ml) of wine, 1 pint (600ml) of beer, or one measure of spirits?', 'radio', self::scored([['at least 2 per day', 1, 0, 0], ['1-2 most days', 2, 2, 0], ['1-2 per week', 3, 4, 0], ['less than weekly', 4, 4, 0]])],
            ['How often do you eat fried foods?', 'radio', $freq([[1, 0, 0], [2, 0, 2], [3, 0, 3], [4, 0, 4]])],
            ['How often do you eat processed "fast food" (e.g. ready meals or takeaways)?', 'radio', $freq([[1, 0, 0], [2, 0, 2], [3, 0, 3], [4, 0, 4]])],
            ['How often do you eat processed meats (such as sausages, ham or smoked salmon), or meat alternatives (e.g. Quorn)?', 'radio', $freq([[1, 0, 0], [2, 0, 2], [3, 0, 3], [4, 0, 4]])],
            ['How often do you eat meals that are homemade from scratch (e.g. sauces made rather than bought)?', 'radio', $freq([[4, 0, 4], [3, 0, 2], [2, 0, 1], [1, 0, 0]])],
            ['How often do you eat milk chocolate (< 70%), pastries, cakes, biscuits or sweets?', 'radio', $freq([[1, 0, 0], [2, 2, 2], [3, 3, 3], [4, 4, 4]])],
            ['How many portions of vegetables (including vegetable juices, beans, lentils, pulses, sweet potatoes but NOT potatoes) do you typically eat daily (portion = 80g, i.e. 1 medium carrot or equivalent)?', 'radio', self::scored([['0', 1, 0, 0], ['1-2', 2, 0, 2], ['3-4', 3, 0, 4], ['5 or more', 4, 0, 4]])],
            ['How many portions of fresh fruit (excluding bananas and fruit juices) do you typically eat daily (portion = 80g, i.e. 1 medium apple or equivalent)?', 'radio', self::scored([['0', 1, 2, 1], ['1-2', 3, 4, 2], ['3-4', 4, 2, 4], ['5 or more', 2, 1, 3]])],
            ['How much fluid do you drink each day (include water and herbal teas, but not caffeinated drinks, fruit juices, sodas or sports drinks)?', 'radio', self::scored([['a small glass (200ml)', 1, 0, 0], ['up to 1 litre', 2, 0, 0], ['1-2 litres', 4, 0, 0], ['more than 2 litres', 3, 0, 0]])],
            ['How often do you choose whole grain foods rather than white rice/pasta, foods made with white flour or white bread?', 'radio', self::scored([['always', 4, 0, 4], ['often', 3, 0, 3], ['occasionally', 2, 0, 1], ['rarely or never', 1, 0, 0]])],
            ['How many slices of bread do you eat per day, on average?', 'radio', self::scored([['none', 4, 4, 0], ['1-2', 3, 3, 0], ['3-4', 2, 1, 0], ['more than 4', 1, 0, 0]])],
            ['Are there some foods you feel addicted to or that you crave?', 'radio', self::scored([['Yes', 1, 0, 0], ['No', 4, 0, 0]])],
            ['If your answer to question 15 is yes, then which foods do you crave?', 'textarea', null],
            ['How often do you eat oily fish (e.g. salmon, sardines, mackerel)? Don\'t include tinned tuna.', 'radio', self::scored([['4 or more times or week', 3, 0, 3], ['2-3 times or week', 4, 0, 4], ['once per week', 2, 0, 2], ['less than weekly', 1, 0, 0]])],
            ['How often do you eat nuts or seeds (e.g. pumpkin, sunflower, flax, sesame)?', 'radio', self::scored([['3 or more times per week', 4, 0, 4], ['2-3 times or week', 3, 0, 3], ['once per week', 2, 0, 2], ['less than weekly', 1, 0, 1]])],
            ['Which oils do you typically use for cooking (frying, baking)? Please select TWO options that best apply to you.', 'checkbox', self::scored([['sunflower/vegetable oil/margarine', 1, 0, 0], ['olive oil', 3, 0, 2], ['butter', 3, 0, 2], ['lard/dripping/goose fat', 4, 0, 2], ['coconut oil/ghee', 4, 0, 2], ['rapeseed oil', 2, 0, 1]])],
            ['If you repeatedly diet to try to lose weight, how often do you try out different diets, or go back to a diet after a break (YoYo dieting)?', 'radio', self::scored([['Always', 1, 0, 0], ['Frequently', 2, 0, 0], ['Occasionally', 3, 0, 0], ['Never', 4, 0, 0]])],
            ['What quality of meat and fish do you usually most often eat?', 'radio', self::scored([['free range/organic/wild', 4, 0, 4], ['supermarket best quality or superior range', 3, 0, 4], ['supermarket value range or processed meats', 1, 0, 1], ['do not eat meat or fish', 2, 0, 3]])],
            ['How often do you drink sports drinks or carbonated drinks such as colas (diet or original)?', 'radio', $everyOrMost([[1, 1, 1], [2, 3, 3], [3, 4, 4], [4, 4, 4]])],
            ['Do you choose foods labelled "low fat" over the standard version?', 'radio', self::scored([['Yes', 4, 4, 4], ['No', 1, 0, 0]])],
            ['How often do you eat crisps or savoury snacks including dry roasted peanuts?', 'radio', $everyOrMost([[1, 0, 0], [2, 2, 2], [3, 3, 4], [4, 4, 4]])],
            ['How often do you drink "shop bought" fruit juices or smoothies?', 'radio', $everyOrMost([[1, 0, 0], [2, 2, 1], [3, 3, 2], [4, 4, 3]])],
            ['How often do you eat fermented foods such as natural yogurt, sauerkraut, kimchi, kombucha etc?', 'radio', $everyOrMost([[4, 0, 4], [3, 0, 3], [2, 0, 1], [1, 0, 0]])],
            ['Is there anything else regarding your current diet that you would like us to be aware of, for example any intolerances?', 'textarea', null],
        ];

        $list = [];
        foreach ($questions as $i => [$label, $type, $options]) {
            $n = $i + 1;
            $item = self::q("q{$n}", "{$n}. {$label}", $type);
            if ($options !== null) {
                $item['options'] = $options;
            }
            if ($type === 'textarea') {
                $item['required'] = false;
            }
            if ($n === 16) {
                $item['show_if'] = ['key' => 'q15', 'in' => ['0']]; // "Yes" is option position 0
            }
            $list[] = $item;
        }

        return [
            'key' => 'diet',
            'title' => self::TYPES['diet'],
            'sections' => [['title' => 'Diet Questionnaire', 'questions' => $list]],
        ];
    }

    // -------------------------------------------------------------------- gppaq

    private static function gppaq(): array
    {
        $hours = self::positional(['None', 'Some but less than 1 hour', '1 hour but less than 3 hours', '3 hours or more']);

        return [
            'key' => 'gppaq',
            'title' => self::TYPES['gppaq'],
            'sections' => [[
                'title' => 'General Practice Physical Activity Questionnaire',
                'questions' => [
                    self::q('occupation', '1. What is your current job or occupation?', 'text', ['required' => false]),
                    self::q('work_activity', '2. Please describe the type and amount of physical activity involved in your work:', 'radio', ['options' => self::positional([
                        'I am not in employment (e.g. retired, unemployed, student)',
                        'I spend most of my time at work sitting (e.g. office, driving)',
                        'I spend most of my time at work standing or walking but not carrying/lifting (e.g. shop assistant, teaching)',
                        'My work involves definite physical effort including handling heavy objects and use of tools (e.g. plumber, electrician)',
                        'My work involves vigorous physical activity including handling very heavy objects (e.g. builder, labourer)',
                    ])]),
                    self::q('walking_hours', '3. During the last week, how many hours did you spend on each of the following activities? Walking:', 'radio', ['options' => $hours]),
                    self::q('cycling_hours', '4. During the last week, how many hours did you spend cycling?', 'radio', ['options' => $hours]),
                    self::q('gym_hours', '5. During the last week, how many hours did you spend on swimming/keep fit/gym?', 'radio', ['options' => $hours]),
                    self::q('housework_hours', '6. During the last week, how many hours did you spend on housework/childcare?', 'radio', ['options' => $hours]),
                    self::q('gardening_hours', '7. During the last week, how many hours did you spend gardening/DIY?', 'radio', ['options' => $hours]),
                    self::q('walking_pace', '8. How would you describe your usual walking pace?', 'radio', ['options' => self::positional([
                        'Slow pace (i.e. less than 3 mph)', 'Steady average pace', 'Brisk pace', 'Fast pace (i.e. over 4 mph)',
                    ])]),
                    self::q('relative_activity', '9. How active would you say you are compared to other people your age?', 'radio', ['options' => self::positional([
                        'Much less active', 'Less active', 'About the same', 'More active', 'Much more active',
                    ])]),
                    self::q('barriers', '10. Are there any physical activities you would like to do more of, or barriers preventing you from being more active?', 'textarea', ['required' => false]),
                ],
            ]],
        ];
    }
}
