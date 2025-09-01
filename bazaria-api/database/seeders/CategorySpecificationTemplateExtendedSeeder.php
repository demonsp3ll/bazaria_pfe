<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
use App\Models\CategorySpecificationTemplate;

class CategorySpecificationTemplateExtendedSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [


            'laptops' => [
                'template_name' => 'Laptop Specs v1',
                'fields' => [
                    'brand'       => sel(['Apple','Dell','HP','Lenovo','Asus','Acer']),
                    'cpu'         => sel(['Intel i5','Intel i7','Intel i9','Ryzen 5','Ryzen 7','Ryzen 9','Apple M1','Apple M2','Apple M3']),

                    'ram'         => axis(['8GB','16GB','32GB','64GB'], ['08G'=>'08G','16G'=>'16G','32G'=>'32G','64G'=>'64G']),
                    'storage'     => axis(['256GB SSD','512GB SSD','1TB SSD','2TB SSD'], ['256'=>'256','512'=>'512','1TB'=>'1TB','2TB'=>'2TB']),
                    'color'       => axis(colors(['Black','Silver','Gray','Blue','Other'])),

                    'screen_size' => num(10, 20, 0.1, true),
                    'touchscreen' => bool(),
                ]
            ],
            'smartphones' => [
                'template_name' => 'Smartphone Specs v1',
                'fields' => [
                    'brand'       => sel(['Apple','Samsung','Google','Xiaomi','OnePlus','Huawei']),
                    'model'       => text(true),
                    'ram'         => sel(['4GB','6GB','8GB','12GB']),
                    'screen_size' => num(4.5, 7.5, 0.1, true),
                    'network'     => sel(['4G','5G']),
                    'dual_sim'    => bool(),

                    'storage'     => axis(['64GB','128GB','256GB','512GB','1TB'], ['64'=>'064','128'=>'128','256'=>'256','512'=>'512','1TB'=>'1TB']),
                    'color'       => axis(colors()),
                ]
            ],
            'tablets' => [
                'template_name' => 'Tablet Specs v1',
                'fields' => [
                    'brand'   => sel(['Apple','Samsung','Lenovo','Huawei','Xiaomi']),
                    'screen_size' => num(7, 13, 0.1, true),

                    'storage' => axis(['64GB','128GB','256GB','512GB']),
                    'color'   => axis(colors()),
                ]
            ],
            'headphones' => [
                'template_name' => 'Headphones Specs v1',
                'fields' => [
                    'type'        => sel(['In-Ear','On-Ear','Over-Ear']),
                    'connectivity'=> sel(['Wired','Bluetooth','ANC Bluetooth']),

                    'color'       => axis(colors(['Black','White','Silver','Blue','Red'])),
                ]
            ],
            'cameras' => [
                'template_name' => 'Camera Specs v1',
                'fields' => [
                    'brand'        => sel(['Canon','Nikon','Sony','Fujifilm','Panasonic']),
                    'sensor'       => sel(['Full Frame','APS-C','Micro Four Thirds']),
                    'resolution_mp'=> num(10, 100, 1, true),
                    'mount'        => sel(['EF','RF','F','Z','E','X','MFT']),

                    'color'        => axis(colors(['Black','Silver'])),
                ]
            ],


            't-shirts' => [
                'template_name' => 'T-Shirt Specs v1',
                'fields' => [
                    'material'  => sel(['Cotton','Polyester','Blend']),
                    'fit'       => sel(['Regular','Slim','Oversized']),
                    'care'      => msel(['Machine Wash','Hand Wash','Do Not Bleach','Tumble Dry Low']),

                    'size'      => axis(['XS','S','M','L','XL','2XL'], ['XS'=>'XS','S'=>'S','M'=>'M','L'=>'L','XL'=>'XL','2XL'=>'2X']),
                    'color'     => axis(colors()),
                ]
            ],
            'hoodies' => [
                'template_name' => 'Hoodie Specs v1',
                'fields' => [
                    'material'  => sel(['Cotton','Fleece','Blend']),
                    'style'     => sel(['Pullover','Zip']),

                    'size'      => axis(['XS','S','M','L','XL','2XL']),
                    'color'     => axis(colors()),
                ]
            ],
            'dresses' => [
                'template_name' => 'Dress Specs v1',
                'fields' => [
                    'material' => sel(['Cotton','Linen','Silk','Polyester','Blend']),
                    'length'   => sel(['Mini','Midi','Maxi']),

                    'size'     => axis(['XS','S','M','L','XL']),
                    'color'    => axis(colors()),
                ]
            ],
            'shoes' => [
                'template_name' => 'Shoes Specs v1',
                'fields' => [
                    'material' => sel(['Leather','Suede','Canvas','Synthetic']),

                    'shoe_size'=> axis(['35','36','37','38','39','40','41','42','43','44','45'], [
                        '35'=>'35','36'=>'36','37'=>'37','38'=>'38','39'=>'39','40'=>'40','41'=>'41','42'=>'42','43'=>'43','44'=>'44','45'=>'45'
                    ]),
                    'color'    => axis(colors()),
                ]
            ],


            'rings' => [
                'template_name' => 'Ring Specs v1',
                'fields' => [
                    'material'   => sel(['Gold','Silver','Platinum','Stainless Steel']),
                    'stone'      => sel(['None','Diamond','Sapphire','Emerald','Ruby']),

                    'ring_size'  => axis(['5','6','7','8','9','10','11'], [
                        '5'=>'05','6'=>'06','7'=>'07','8'=>'08','9'=>'09','10'=>'10','11'=>'11'
                    ]),
                    'color'      => axis(colors(['Gold','Silver','Rose Gold'], ['Gold'=>'GLD','Silver'=>'SLV','Rose Gold'=>'RGL'])),
                ]
            ],
            'necklaces' => [
                'template_name' => 'Necklace Specs v1',
                'fields' => [
                    'material' => sel(['Gold','Silver','Platinum','Stainless Steel']),

                    'length'   => axis(['40cm','45cm','50cm','60cm'], ['40cm'=>'40','45cm'=>'45','50cm'=>'50','60cm'=>'60']),
                    'color'    => axis(colors(['Gold','Silver','Rose Gold'], ['Rose Gold'=>'RGL'])),
                ]
            ],
            'bracelets' => [
                'template_name' => 'Bracelet Specs v1',
                'fields' => [
                    'material' => sel(['Gold','Silver','Leather','Beads']),

                    'length'   => axis(['16cm','18cm','20cm','22cm']),
                    'color'    => axis(colors()),
                ]
            ],
            'earrings' => [
                'template_name' => 'Earrings Specs v1',
                'fields' => [
                    'material' => sel(['Gold','Silver','Platinum','Stainless Steel']),

                    'color'    => axis(colors()),
                ]
            ],


            'mugs' => [
                'template_name' => 'Mug Specs v1',
                'fields' => [
                    'material'        => sel(['Ceramic','Glass','Stainless Steel','Enamel']),
                    'capacity_ml'     => num(100, 1000, 50, true),
                    'microwave_safe'  => bool(),
                    'dishwasher_safe' => bool(),

                    'color'           => axis(colors(['White','Black','Red','Blue','Green'])),
                ]
            ],
            'candles' => [
                'template_name' => 'Candle Specs v1',
                'fields' => [
                    'wax_type' => sel(['Soy','Paraffin','Beeswax','Coconut']),
                    'scent'    => sel(['Vanilla','Lavender','Citrus','Rose','Sandalwood']),

                    'size'     => axis(['Small','Medium','Large'], ['Small'=>'S','Medium'=>'M','Large'=>'L']),
                ]
            ],
            'pillows' => [
                'template_name' => 'Pillow Specs v1',
                'fields' => [
                    'fill' => sel(['Down','Feather','Polyester','Memory Foam']),

                    'size'  => axis(['40x40','50x50','60x60']),
                    'color' => axis(colors()),
                ]
            ],
            'wall-art' => [
                'template_name' => 'Wall Art Specs v1',
                'fields' => [
                    'medium' => sel(['Print','Canvas','Original']),

                    'size'   => axis(['A4','A3','A2','A1']),
                ]
            ],


            'skincare' => [
                'template_name' => 'Skincare Specs v1',
                'fields' => [
                    'skin_type' => msel(['Normal','Dry','Oily','Combination','Sensitive']),

                    'size'      => axis(['30ml','50ml','100ml'], ['30ml'=>'30','50ml'=>'50','100ml'=>'100']),
                ]
            ],
            'makeup' => [
                'template_name' => 'Makeup Specs v1',
                'fields' => [
                    'product_type' => sel(['Foundation','Lipstick','Mascara','Blush','Eyeshadow']),

                    'shade'        => axis(['Fair','Light','Medium','Tan','Deep'], ['Fair'=>'F','Light'=>'L','Medium'=>'M','Tan'=>'T','Deep'=>'D']),
                ]
            ],
            'perfume' => [
                'template_name' => 'Perfume Specs v1',
                'fields' => [
                    'scent_family' => sel(['Floral','Citrus','Woody','Oriental','Fresh']),

                    'size'         => axis(['30ml','50ml','100ml']),
                ]
            ],


            'board-games' => [
                'template_name' => 'Board Game Specs v1',
                'fields' => [
                    'players' => sel(['1-2','2-4','3-6','4+']),
                    'age'     => sel(['3+','7+','12+','16+']),

                    'edition' => axis(['Standard','Deluxe','Collector']),
                ]
            ],
            'puzzles' => [
                'template_name' => 'Puzzle Specs v1',
                'fields' => [
                    'theme'       => sel(['Landscape','Animals','Art','Abstract']),

                    'piece_count' => axis(['500','1000','1500','2000'], ['500'=>'500','1000'=>'1000','1500'=>'1500','2000'=>'2000']),
                ]
            ],


            'books-fiction' => [
                'template_name' => 'Fiction Book Specs v1',
                'fields' => [
                    'author'   => text(true),
                    'language' => sel(['EN','FR','ES','DE','AR']),

                    'format'   => axis(['Paperback','Hardcover','eBook'], ['Paperback'=>'PB','Hardcover'=>'HB','eBook'=>'EB']),
                ]
            ],
            'books-nonfiction' => [
                'template_name' => 'Non-Fiction Book Specs v1',
                'fields' => [
                    'author'   => text(true),
                    'language' => sel(['EN','FR','ES','DE','AR']),

                    'format'   => axis(['Paperback','Hardcover','eBook']),
                ]
            ],


            'fitness-equipment' => [
                'template_name' => 'Fitness Equipment Specs v1',
                'fields' => [
                    'equipment' => sel(['Dumbbell','Kettlebell','Barbell','Resistance Band','Yoga Mat']),

                    'weight'    => axis(['2kg','5kg','10kg','15kg','20kg'], ['2kg'=>'02','5kg'=>'05','10kg'=>'10','15kg'=>'15','20kg'=>'20']),
                    'color'     => axis(colors()),
                ]
            ],
            'camping-gear' => [
                'template_name' => 'Camping Gear Specs v1',
                'fields' => [
                    'type'    => sel(['Tent','Sleeping Bag','Backpack','Stove']),

                    'color'   => axis(colors()),
                ]
            ],


            'chairs' => [
                'template_name' => 'Chair Specs v1',
                'fields' => [
                    'material' => sel(['Wood','Metal','Plastic','Upholstered']),

                    'color'    => axis(colors(['Black','White','Gray','Blue','Green','Brown'])),
                ]
            ],
            'tables' => [
                'template_name' => 'Table Specs v1',
                'fields' => [
                    'material' => sel(['Wood','Metal','Glass']),

                    'size'     => axis(['Small','Medium','Large']),
                ]
            ],
            'lighting' => [
                'template_name' => 'Lighting Specs v1',
                'fields' => [
                    'type' => sel(['Ceiling','Floor','Desk','Wall']),

                    'color' => axis(colors(['Black','White','Brass','Chrome'], ['Brass'=>'BRS','Chrome'=>'CHM'])),
                ]
            ],


            'cookware' => [
                'template_name' => 'Cookware Specs v1',
                'fields' => [
                    'material' => sel(['Stainless Steel','Cast Iron','Nonstick','Aluminum']),

                    'size'     => axis(['16cm','20cm','24cm','28cm']),
                ]
            ],
            'knives' => [
                'template_name' => 'Knife Set Specs v1',
                'fields' => [
                    'steel' => sel(['X50CrMoV15','VG-10','AUS-8','Damascus']),

                    'pieces'=> axis(['3-piece','5-piece','7-piece','10-piece'], ['3-piece'=>'03','5-piece'=>'05','7-piece'=>'07','10-piece'=>'10']),
                ]
            ],
            'drinkware' => [
                'template_name' => 'Drinkware Specs v1',
                'fields' => [
                    'material' => sel(['Glass','Crystal','Stainless Steel']),

                    'capacity' => axis(['250ml','350ml','500ml']),
                    'color'    => axis(colors(['Clear','Black','Silver','Gold'], ['Clear'=>'CLR','Silver'=>'SLV','Gold'=>'GLD'])),
                ]
            ],


            'dog-collars' => [
                'template_name' => 'Dog Collar Specs v1',
                'fields' => [
                    'material' => sel(['Nylon','Leather','Biothane']),

                    'size'     => axis(['XS','S','M','L','XL']),
                    'color'    => axis(colors()),
                ]
            ],
            'cat-trees' => [
                'template_name' => 'Cat Tree Specs v1',
                'fields' => [

                    'height'   => axis(['100cm','120cm','150cm','180cm'], ['100cm'=>'100','120cm'=>'120','150cm'=>'150','180cm'=>'180']),
                    'color'    => axis(colors(['Gray','Beige','Brown','Black'])),
                ]
            ],


            'car-accessories' => [
                'template_name' => 'Car Accessory Specs v1',
                'fields' => [
                    'type'        => sel(['Seat Cover','Phone Mount','Floor Mat','Dash Cam']),
                    'compatibility'=> sel(['Universal','Brand-specific']),

                    'color'       => axis(colors()),
                ]
            ],
        ];

        DB::transaction(function () use ($templates) {
            foreach ($templates as $slug => $tpl) {
                $cat = Category::where('slug', $slug)->first();
                if (!$cat) { continue; }


                CategorySpecificationTemplate::where('category_id', $cat->id)->update(['is_active' => false]);


                $fields = [];
                foreach ($tpl['fields'] as $key => $cfg) {
                    $fields[$key] = $cfg;
                }

                CategorySpecificationTemplate::create([
                    'category_id'          => $cat->id,
                    'template_name'        => $tpl['template_name'],
                    'specification_fields' => $fields,
                    'is_active'            => true,
                ]);
            }
        });
    }
}

/* ---------- Tiny helpers below. Keep them in this file. ---------- */

function text(bool $required = false): array {
    return ['type' => 'text', 'required' => $required];
}
function bool(bool $required = false): array {
    return ['type' => 'boolean', 'required' => $required];
}
function num($min, $max, $step = 1, bool $required = false): array {
    return ['type' => 'number', 'required' => $required, 'min' => $min, 'max' => $max, 'step' => $step];
}
function sel(array $options, bool $required = true, array $codeMap = []): array {
    return ['type' => 'select', 'required' => $required, 'options' => array_values($options)] + (empty($codeMap) ? [] : ['code_map' => $codeMap]);
}
function msel(array $options, bool $required = false): array {
    return ['type' => 'multi_select', 'required' => $required, 'options' => array_values($options)];
}
function axis(array $options, array $codeMap = []): array {
    if (empty($codeMap)) {
        $codeMap = [];
        foreach ($options as $opt) {
            $abbr = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)$opt), 0, 3));
            $codeMap[$opt] = $abbr ?: strtoupper((string)$opt);
        }
    }
    return ['type' => 'select', 'required' => true, 'options' => array_values($options), 'variant_axis' => true, 'code_map' => $codeMap];
}
function colors(array $opts = ['Black','White','Gray','Silver','Blue','Red','Green','Yellow','Brown','Beige'], array $over = []): array {
    $base = [
        'Black'=>'BLK','White'=>'WHT','Gray'=>'GRY','Silver'=>'SLV','Blue'=>'BLU','Red'=>'RED',
        'Green'=>'GRN','Yellow'=>'YLW','Brown'=>'BRN','Beige'=>'BEI','Gold'=>'GLD','Clear'=>'CLR'
    ];
    $map = [];
    foreach ($opts as $c) { $map[$c] = $over[$c] ?? ($base[$c] ?? strtoupper(substr($c,0,3))); }
    return $opts;
}
