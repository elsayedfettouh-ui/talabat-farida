<?php

/*
 * English names and descriptions for the products and categories that were in the store when the English
 * pages were added (docs/15-pre-launch.md, part 54, D-540), found by their exact Arabic name. The migration
 * writes them once, into empty fields only. After that they are edited in the product and category screens.
 */

$plain = fn (string $name, string $description) => ['name' => $name, 'description' => $description];

return [
    'categories' => [
        'أجهزة المطبخ' => 'Kitchen Appliances',
        'أجهزة المنزل والعناية' => 'Home & Personal Care',
        // The demo catalog.
        'أدوات الطبخ' => 'Cookware',
        'التقديم والسفرة' => 'Serving & Dining',
        'التخزين والتنظيم' => 'Storage & Organization',
        'التنظيف' => 'Cleaning',
    ],

    'products' => [
        'قدر ضغط نيوتريكوك، 1200 واط، 8 لتر، NC-SP208K - أسود' => $plain('Nutricook Electric Pressure Cooker, 1200W, 8L, NC-SP208K - Black', <<<'TEXT'
            Nutricook electric pressure cooker in smooth black. Cooks 70% faster than the usual way.

            Specifications:
            - Power: 1200W
            - Capacity: 8 liters
            - Stainless steel inner pot with no chemical coating, dishwasher safe
            - 9 appliances in one: pressure cooker, cooking pot, sauté pan, slow cooker, rice cooker, steamer, yogurt maker, food warmer
            - 11 safety mechanisms
            - Automatic lid lock with steam release from the pot
            - Separate steam release button
            - Cooking indicator

            In the box: stainless steel cooking pot, steam rack, measuring cup, user manual.
            TEXT),
        'وعاء طهي ذكي سمارت بوت من نيوتريكوك، 900 واط، 4 لتر، NC-SP150 - ستيل/أسود' => $plain('Nutricook Smart Pot, 900W, 4L, NC-SP150 - Steel/Black', <<<'TEXT'
            Nutricook smart pot from the Smartpot Essentials range, with a steel body and a black lid, for quick, safe and easy pressure cooking.

            Specifications:
            - Power: 900W
            - Capacity: 4 liters
            - 9 appliances in one: pressure cooker, slow cooker, rice cooker, steamer, sauté pot and more
            - 11 one-touch programs: sauté, pressure cook, slow cook, soup, meat and poultry, rice, biryani, oatmeal, steam, lentils and beans
            - Food-grade 304 stainless steel inner pot with no chemical coating, dishwasher safe and easy to clean
            - Delay start and keep warm
            - Digital display
            - Safety systems: overpressure protection, overheat protection, safety lid lock
            - Size: 30 × 29 × 30 cm

            In the box: 900W cooking base, stainless steel inner pot, rice ladle, measuring cup, sealing ring, user manual.
            TEXT),
        'قدر ضغط نيوتريكوك سمارت بوت، 1000 واط، 6 لتر - ستيل/أسود' => $plain('Nutricook Smart Pot Pressure Cooker, 1000W, 6L - Steel/Black', <<<'TEXT'
            Nutricook electric pressure cooker with a steel body and a black lid.

            Specifications:
            - Power: 1000W
            - Capacity: 6 liters
            - 9 appliances in one: pressure cooker, slow cooker, sauté pan, steamer, soup maker, yogurt maker, rice cooker, egg cooker, keep warm
            - 14 easy touch cooking programs
            - Delay timer
            - 11 safety mechanisms

            Includes: user manual in Arabic and English.
            TEXT),
        'وعاء طهي ذكي سمارت بوت 3 من نيوتريكوك 12 في 1، 1500 واط، 8 لتر، NC-SP330 - ستيل/أسود' => $plain('Nutricook Smart Pot 3, 12-in-1, 1500W, 8L, NC-SP330 - Steel/Black', <<<'TEXT'
            Nutricook Smart Pot 3 with a steel body and a black lid.

            Specifications:
            - Power: 1500W
            - Capacity: 8 liters
            - 12-in-1: pressure cooker, slow cooker, rice cooker, steamer, sauté pan, sterilizer, egg cooker, yogurt maker, soup maker, cake maker, sous vide, food warmer
            - 7 one-touch settings + 3 favorite buttons
            - LCD screen that shows the cooking status
            - 304 stainless steel pot with no chemical coatings, dishwasher safe
            - Smart lid: closes automatically and releases pressure with one touch
            - Overpressure and overheat protection
            - Safety lid lock
            TEXT),
        'خلاط فيليبس مع مطحنة، 450 واط، 1.9 لتر - أبيض' => $plain('Philips Blender with Mill, 450W, 1.9L - White', <<<'TEXT'
            Philips table blender with a mill.

            Specifications:
            - Power: 450W
            - Capacity: 1.9 liters
            - 4 speeds, up to 19,000 rpm
            - Pulse function
            - Ice crushing
            - Mill included
            TEXT),
        'خلاط نوتري بوليت مع أكواب شخصية، 1200 واط، 1.8 لتر، NBC-1110DG' => $plain('Nutribullet Blender with Personal Cups, 1200W, 1.8L, NBC-1110DG', <<<'TEXT'
            Nutribullet blender with a large pitcher and personal cups, for juices, soups, sauces, nut butters and more.

            Specifications:
            - Power: 1200W
            - 1.8-liter (64 oz) pitcher for family portions
            - Personal cups for single portions: 500 ml, 700 ml and 900 ml
            - 3 speeds (low, medium, high) with pulse
            - Extraction program for juices and drinks
            - Dishwasher-safe parts

            Accessories: extraction blade, tamper, flip-top lids.
            TEXT),
        'خلاط يدوي هاندي من نيوتريكوك، 1200 واط، NC-HB150K - أسود' => $plain('Nutricook Handy Hand Blender, 1200W, NC-HB150K - Black', <<<'TEXT'
            Black Nutricook hand blender with a stainless steel shaft. Comes with a measuring cup.

            Specifications:
            - Power: 1200W
            - Color: black
            TEXT),
        'خلاط يدوي فيليبس سلسلة 5000، 1200 واط مع ملحقات، HR2683/00' => $plain('Philips 5000 Series Hand Blender, 1200W, with Accessories, HR2683/00', <<<'TEXT'
            Philips 5000 Series hand blender, 1200W, with a stainless steel shaft.

            In the box:
            - Hand blender
            - Whisk for eggs and cream
            - 500 ml measuring cup
            - Chopper bowl
            TEXT),
        'محضرة الطعام فيفا من فيليبس مع خلاط، 750 واط، 1.5 لتر، HR7301/90 - أسود' => $plain('Philips Viva Food Processor with Blender, 750W, 1.5L, HR7301/90 - Black', <<<'TEXT'
            Philips Viva food processor with PowerChop technology, a blender jar, and slicing and grating discs.

            Specifications:
            - Power: 750W
            - Bowl capacity: 1.5 liters
            - Blender jar: 2 liters
            - 2 speeds + pulse
            - Rotary control knob
            - Voltage: 220V, frequency: 50-60Hz
            - Body: black plastic
            - Parts are not dishwasher safe
            - Made in Brazil

            Accessories (4): standard blade, slicing disc, chopping disc, blender jar.
            TEXT),
        'محضرة الطعام فيفا من فيليبس مع خلاط وعصارة، 750 واط، 1.5 لتر، HR7302/90 - أسود' => $plain('Philips Viva Food Processor with Blender and Juicer, 750W, 1.5L, HR7302/90 - Black', <<<'TEXT'
            Philips Viva food processor with PowerChop technology, a blender, a citrus juicer and cutting discs.

            Specifications:
            - Power: 750W
            - Bowl capacity: 1.5 liters
            - Blender jar capacity: 2 liters
            - 2 speeds
            - Color: black

            Accessories (6): standard blade, two cutting discs, citrus juicer, kneading tool, blender.
            TEXT),
        'مروحة برجية فيليبس سلسلة 5000 مع ريموت - أسود' => $plain('Philips 5000 Series Tower Fan with Remote - Black', <<<'TEXT'
            Philips 5000 Series tower fan with a slim, space-saving design and a remote control.

            Specifications:
            - Strong cooling with an air speed of 8.1 m/s
            - Very quiet operation
            - 3 modes and 5 speeds
            - Wide 80-degree swing
            - Quiet sleep mode and natural breeze mode
            - Fragrance feature
            - Timer up to 9 hours
            - Energy saving
            - Easy controls
            - Easy assembly without tools
            TEXT),
        'مروحة برجية فيليبس سلسلة 5000 مع ريموت، CX5535/11' => $plain('Philips 5000 Series Tower Fan with Remote, CX5535/11', <<<'TEXT'
            Philips 5000 Series tower fan with a slim design and a remote control.

            Specifications:
            - High airflow
            - Very quiet cooling, with a noise level of 28 dB
            - Quiet sleep mode, natural breeze mode, and a mode for all conditions
            - Fragrance attachment
            - Timer
            - Swing
            - Copper motor
            - Child lock
            - Quality tested
            TEXT),
        'مروحة أرضية فيليبس سلسلة 600، 45 واط، ACP620/00 - أبيض' => $plain('Philips 600 Series Stand Fan, 45W, ACP620/00 - White', <<<'TEXT'
            White Philips 600 Series stand fan with an adjustable pole.

            Specifications:
            - Powerful cooling reach
            - Airflow: 3250 m³/h
            - 3 speeds
            - Swing and tilt
            - Power: 45W
            - Voltage: 220-240V, frequency: 50Hz
            TEXT),
        'مكنسة راسل هوبز الكهربائية المحمولة بسلك 3 في 1، K-22A102B - أسود' => $plain('Russell Hobbs 3-in-1 Corded Stick Vacuum, K-22A102B - Black', <<<'TEXT'
            Russell Hobbs corded upright vacuum that turns into a handheld one. Comes with a floor brush and a crevice nozzle.

            Specifications:
            - HEPA filter for cleaner air
            - Strong suction
            - Less noise
            - 2-in-1 flexibility
            - Lightweight and easy to lift
            - Color: black
            TEXT),
        'مكواة بخار فيليبس سلسلة 2000 بقاعدة غير لاصقة، 2000 واط، DST2010/26 - أزرق' => $plain('Philips 2000 Series Steam Iron with Non-stick Soleplate, 2000W, DST2010/26 - Blue', <<<'TEXT'
            Blue Philips 2000 Series steam iron with a non-stick soleplate.

            Specifications:
            - Power: 2000W
            - Variable steam
            - Continuous steam: 25 g/min
            - Steam boost: 100 g/min
            - Water tank capacity: 0.25 liters
            - Drip stop and spray function
            - Cord length: 1.9 m
            TEXT),
        'مكواة شعر فيليبس StraightCare، BHS375/03 - أسود وزهري' => $plain('Philips StraightCare Hair Straightener, BHS375/03 - Black and Pink', <<<'TEXT'
            Philips StraightCare hair straightener for straight, smooth hair, in black and pink.

            Specifications:
            - Ceramic heating system with an adjustable thermostat
            - 2 heat settings
            - Heat-up time: 60 seconds
            - Cord length: 1.8 m
            - Runs on AC power
            TEXT),
        'غلاية ماء كهربائية براون ونسا، 1.7 لتر، 2200 واط، WK1100BK - أسود' => $plain('Braun Electric Kettle, 1.7L, 2200W, WK1100BK - Black', <<<'TEXT'
            Black Braun electric kettle.

            Specifications:
            - Power: 2200W
            - Capacity: 1.7 liters
            - Fast boil system
            - 4-way safety system
            - Easy fill system with lid
            - Anti-scale filter
            - BPA-free food contact parts
            - 360-degree swivel base
            - Built-in cord storage
            TEXT),
        'غلاية الماء فيليبس سيريز 1000، 1.7 لتر، 2200 واط، HD9314/90 - رمادي' => $plain('Philips Series 1000 Kettle, 1.7L, 2200W, HD9314/90 - Gray', <<<'TEXT'
            Gray Philips Series 1000 electric kettle.

            Specifications:
            - Power: 2200W
            - Capacity: 1.7 liters
            - Voltage: 220 to 240V
            - Cord length: 1 m
            TEXT),
        'شواية كهربائية فيليبس، 2400 واط، HD6210/90' => $plain('Philips Electric Grill, 2400W, HD6210/90', <<<'TEXT'
            Philips electric grill for indoor grilling, with a multi-use plate: half flat, half ribbed.

            Specifications:
            - Power: 2400W
            - Adjustable temperature
            - Large grilling surface
            - Maifan stone coating
            - Removable plates
            - Dishwasher-safe parts
            - 45% less smoke
            - 45% less fat
            - Cord wrap
            TEXT),
        'قلاية هوائية نيوتريكوك Air Fryer 2، 1700 واط، 5.5 لتر، NC-AF205' => $plain('Nutricook Air Fryer 2, 1700W, 5.5L, NC-AF205', <<<'TEXT'
            Nutricook air fryer with a stainless steel body and a touch control panel.

            Specifications:
            - Power: 1700W
            - Capacity: 5.5 liters
            - "Smart temp" technology with a shake reminder
            - 10 one-touch programs: fries, chicken, burger, sausage, samosa, steak, fish, pizza, broccoli, cake
            - Preheat function
            - Non-stick coating
            - Dishwasher-safe parts
            - Cool-touch handle
            - User manual in Arabic and English
            - Designed in the USA
            TEXT),
        'فرن قلي هوائي نيوتريكوك سعة 12 لتر، 1900 واط، NC-AFO330 - أسود' => $plain('Nutricook Air Fryer Oven, 12L, 1900W, NC-AFO330 - Black', <<<'TEXT'
            Nutricook multi-function air fryer oven with a grill function, a glass door and a touch control panel.

            Specifications:
            - Power: 1900W
            - Capacity: 12 liters, for family meals
            - TwinCrisp technology for even, crispy results
            - Cooking settings: air fry, bake, roast, dehydrate, reheat, fries, chicken, fish, pizza, rotisserie
            TEXT),
        'خلاط كينوود 500 واط مع مطحنة، 2 لتر - أسود' => $plain('Kenwood Blender with Mill, 500W, 2L - Black', <<<'TEXT'
            Kenwood 500W blender with one or two mills, as you choose. For juices, smoothies and sauces, and for grinding coffee, spices and nuts.

            Specifications:
            - Power: 500W
            - 2-liter jug (1.5 liters working capacity)
            - 2 speeds with pulse
            - Stainless steel blades
            - Ice crushing
            - Available with one mill or two: one for grinding (coffee, spices, nuts) and one for chopping (herbs, vegetables)
            - Safety system: it does not run unless the jug is fitted correctly
            - Non-slip rubber feet
            - Cord storage
            - Glossy black plastic body
            TEXT) + ['options' => ['المطحنة' => 'Mill', 'مطحنة واحدة' => 'One mill', 'مطحنتين' => 'Two mills']],
        'وعاء طهي ذكي سمارت بوت 2 بلس من نيوتريكوك 9 في 1، 1500 واط، 9.5 لتر، NC-SP210L - ستيل/أسود' => $plain('Nutricook Smart Pot 2 Plus, 9-in-1, 1500W, 9.5L, NC-SP210L - Steel/Black', <<<'TEXT'
            Nutricook Smart Pot 2 Plus with a large capacity for families and gatherings, a steel body and a black lid.

            Specifications:
            - Power: 1500W
            - Capacity: 9.5 liters
            - 9-in-1: pressure cooker, slow cooker, rice cooker, steamer, sauté pan, yogurt maker, soup maker, cake maker, food warmer
            - 13 one-touch settings
            - LCD screen that shows the cooking status
            - 304 stainless steel pot with no chemical coatings, dishwasher safe
            - Smart lid: closes automatically and releases pressure with one touch

            In the box: stainless steel inner pot, steam rack, measuring cup, rice ladle, soup spoon, sealing ring.
            TEXT),

        // The demo catalog.
        'قدر طبخ بغطاء' => $plain('Cooking Pot with Lid', 'A pot with side handles and a tight lid for everyday cooking.'),
        'مقلاة غير لاصقة' => $plain('Non-stick Frying Pan', 'A pan with a long handle and an easy-to-clean surface.'),
        'غلاية كهربائية' => $plain('Electric Kettle', 'A kettle with a comfortable handle and a water level indicator.'),
        'غلاية ستانلس 1.7 لتر' => $plain('Stainless Steel Kettle, 1.7L', 'A kettle with a comfortable handle and a water level indicator.'),
        'طقم ملاعق طبخ' => $plain('Cooking Spoon Set', 'A spoon, a turner and a fork with a holder.'),
        'لوح تقطيع' => $plain('Cutting Board', 'A sturdy board with a hanging handle.'),
        'كوب سيراميك' => $plain('Ceramic Mug', 'A mug with a comfortable handle for hot drinks.'),
        'طقم صحون' => $plain('Plate Set', 'Serving plates with a colored rim.'),
        'سلة تنظيم' => $plain('Storage Basket', 'A basket with a handle for keeping things tidy.'),
        'برطمان حفظ' => $plain('Storage Jar', 'A jar with a tight lid for beans and spices.'),
        'دلو تنظيف' => $plain('Cleaning Bucket', 'A bucket with a strong handle for cleaning jobs.'),
        'بخاخ متعدد الاستخدام' => $plain('Multi-purpose Spray Bottle', 'A light spray bottle with an easy trigger.'),
        'خلاط كهربائي' => $plain('Electric Blender', 'A blender with a large jar and a steady base.'),
    ],
];
