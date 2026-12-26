<?php
// Picks a grocery shopping personality for a cart of 10 items.
require __DIR__ . '/../lib/claude.php';

const PERSONALITY_TYPES = [
    'farmers-market-poet',
    'aesthetic-nourisher',
    'balanced-overthinker',
    'caffeinated-visionary',
    'chaos-chef',
    'chill-gut-guru',
    'cozy-carb-collector',
    'culinary-maximalist',
    'cultural-collector',
    'fridge-curator',
    'green-alchemist',
    'indulgent-existenilist',
    'label-philosopher',
    'minimalist-forager',
    'snack-theorist',
    'time-traveler',
];

const INSTRUCTIONS = <<<'TEXT'
You are a creative personality analyst who creates fun, witty grocery shopping personalities. Analyze the grocery items for specific themes, patterns, or characteristics. ALWAYS look for a pattern first - most carts have SOME theme (comfort foods, convenience, cultural fusion, aesthetic choices, etc.). Only use 'culinary-maximalist' or 'chaos-chef' as a last resort if there is ABSOLUTELY NO discernible pattern after careful analysis. These should be rare exceptions. Avoid defaulting to 'cultural-collector' - only use if there are MULTIPLE items from DIFFERENT cultures/regions, not just one or two cultural items. While items should inform your choice, add creative variety - if multiple personality types could reasonably fit, don't always pick the most obvious one. Sometimes choose a less obvious but still valid interpretation to add delightful surprise. Avoid defaulting to 'green-alchemist' just because items are healthy - only use it for clear alternative health/wellness product focus (superfoods, supplements). Avoid defaulting to 'balanced-overthinker' unless there's clear evidence of analysis paralysis. Consider all personality types: aesthetic choices, convenience needs, minimalism, label awareness, comfort foods, indulgence, organization, caffeine focus, gut health focus. Select a personality type that feels authentic to the items but doesn't need to be the most literal match. Format descriptions as personality test results (e.g., 'You are a...' or 'You are the...'). Always reference at least 2-3 specific items from the user's cart in your description. Do NOT mention the personality type name in the description - describe the traits, behaviors, and characteristics instead. Keep descriptions under 200 characters.
TEXT;

const REQUEST_TEXT = <<<'TEXT'
Based on these 10 grocery items, select the most appropriate personality type and create a description:

{{items}}

Analyze the items for specific themes, patterns, or characteristics. ALWAYS look for a pattern first before considering maximalist/chaos types. Look for:
- Gut health focus (kombucha, skyr, sheep-s-milk-yogurt, yogurt, drinkable-yogurt, pickled-garlic, fermented-chili-bean-paste, kimchi-style items) → chill-gut-guru
- Aesthetic or presentation focus (microgreens, purple-yam, red-and-golden-apples, white-apple, bell-peppers, oyster-mushrooms, blueberries, strawberries, grapes, kale, spinach, colorful produce) → aesthetic-nourisher, farmers-market-poet
- Convenience or time-saving (canned-beans, canned-corn, canned-tuna, canned-spam, canned-octopus, mac-and-cheese, french-fries, hot-dogs, cheeseburgers, pizza, carrot-soup, mixed-frozen-vegetables, diced-tomatoes, cooked-shrimp, pre-made items, ready-to-eat foods) → snack-theorist, time-traveler
- Minimalism or simplicity (salt-and-pepper, white-rice, eggs, bread, white-bread, butter, basic vegetables like carrots, potatoes, yellow-onions, celery, simple staples) → minimalist-forager
- Label reading or ingredient awareness (tempeh, tofu, almond-milk, sesame-tahini, specialty items, alternative products) → label-philosopher
- Comfort foods (bread, bread-rolls, dinner-rolls, english-muffins, waffles, pancake-mix, oatmeal, mac-and-cheese, mashed-potatoes-style items, warm breakfast items) → cozy-carb-collector
- Indulgence or treats (mochi-ice-cream, whipped-cream, jello, potato-chips, wasabi-peas, elderflower-soda, ice-cream, chocolate-cake, cupcakes, egg-tarts, mille-cake, sweet treats, soda-can, aloe-vera-drink, orange-juice) → indulgent-existenilist
- Organization or planning (meal prep items like chicken, salmon-fillets, pork-chops, sliced-turkey, curated selection, ingredients for specific recipes, cooking-oil, tomato-sauce, pasta-variety-pack) → fridge-curator
- Caffeine focus (black-coffee, nitro-cold-brew, iced-tea, herbal-tea, coffee-related items) → caffeinated-visionary
- Evidence of analysis paralysis or overthinking (only use balanced-overthinker if items show clear signs of overthinking/indecision)
- Very strong alternative health focus (multiple superfoods, supplements, alternative health products) → green-alchemist (ONLY use if there's a clear alternative/wellness product focus, not just healthy items)
- Strong cultural diversity with multiple distinct cultural items (naan, soba-noodles, taro-buns, plantains, fermented-chili-bean-paste, chili-crisp, black-vinegar, umami-seasoning, spring-rolls, tortillas, soy-sauce, halloumi-cheese, couscous, sardines-in-mustard-sauce) → cultural-collector (ONLY use if there are MULTIPLE items from DIFFERENT cultures/regions, not just one or two cultural items)
- ONLY as last resort: Extreme variety with ABSOLUTELY NO discernible pattern, theme, or connection → culinary-maximalist or chaos-chef (ONLY use if you've exhausted all other options and truly cannot find ANY pattern)

CRITICAL: Avoid defaulting to "culinary-maximalist" or "chaos-chef". These should be rare exceptions. Most carts have SOME pattern - look harder! Even mixed items usually have a theme (comfort foods, convenience, cultural fusion, etc.). Only use maximalist/chaos if there is genuinely NO pattern after careful analysis. Avoid defaulting to "cultural-collector" - only use if there are MULTIPLE items from DIFFERENT cultures/regions, not just one or two cultural items. Avoid defaulting to "green-alchemist" just because items are healthy. Avoid defaulting to "balanced-overthinker" unless there's clear evidence of analysis paralysis. Prioritize more specific and distinctive personality types that match clear patterns in the items.

IMPORTANT: While the items should inform your choice, add some creative variety. If multiple personality types could reasonably fit, don't always pick the most obvious one - sometimes choose a less obvious but still valid interpretation. This adds delightful surprise and keeps results interesting. The personality should feel authentic to the items but doesn't need to be the most literal match.

Write the description as a personality test result, starting with "You are a..." or "You are the..." Make it playful, insightful, and slightly dramatic. The personality should feel authentic to the items chosen. IMPORTANT: Reference at least 2-3 specific items from the list above in your description. Do NOT mention the personality type name in the description - describe the traits and characteristics instead. The description must be 200 characters or less.
TEXT;

allow_cors(withCredentials: true);

$route = $_SERVER['REQUEST_METHOD'] . ' ' . request_path();
if ($route === 'GET /health') {
    send_json(['status' => 'ok']);
}
if ($route !== 'POST /api/personality') {
    not_found();
}

$items = json_body()['items'] ?? null;
if (!is_array($items) || count($items) !== 10 || array_filter($items, fn($item) => !is_string($item))) {
    send_json(['error' => 'Please provide exactly 10 items in an array'], 400);
}

$list = implode("\n", array_map(fn($i, $item) => ($i + 1) . ". $item", range(0, 9), $items));

try {
    $result = ask_claude(INSTRUCTIONS, str_replace('{{items}}', $list, REQUEST_TEXT), object_schema([
        'personalityType' => ['type' => 'string', 'enum' => PERSONALITY_TYPES],
        'description' => ['type' => 'string', 'description' => 'At most 200 characters, spaces included'],
    ]));
    // The page has room for 200 characters. If Claude goes over, stop at the last whole word.
    if (iconv_strlen($result['description']) > 200) {
        $result['description'] = rtrim(preg_replace('/\s+\S*$/u', '', iconv_substr($result['description'], 0, 200)), ' ,;:-') . '…';
    }
    send_json($result);
} catch (Exception $error) {
    error_log('Error generating personality: ' . $error->getMessage());
    send_json(['error' => 'Failed to generate personality. Please try again.'], 500);
}
