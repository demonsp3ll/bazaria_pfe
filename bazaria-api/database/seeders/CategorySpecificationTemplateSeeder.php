<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\CategorySpecificationTemplate;

class CategorySpecificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $defs = [
            'laptops' => [
                'template_name' => 'Laptop Specs v1',
                'specification_fields' => [
                    'brand'       => ['type' => 'select', 'required' => true, 'options' => ['Apple','Dell','HP','Lenovo','Asus','Acer']],
                    'cpu'         => ['type' => 'select', 'required' => true, 'options' => ['Intel i5','Intel i7','Intel i9','Ryzen 5','Ryzen 7','Ryzen 9','Apple M1','Apple M2','Apple M3']],
                    'ram'         => ['type' => 'select', 'required' => true, 'options' => ['8GB','16GB','32GB','64GB']],
                    'storage'     => ['type' => 'select', 'required' => true, 'options' => ['256GB SSD','512GB SSD','1TB SSD','2TB SSD']],
                    'screen_size' => ['type' => 'number', 'required' => true, 'min' => 10, 'max' => 20, 'step' => 0.1],
                    'color'       => ['type' => 'multi_select', 'required' => false, 'options' => ['Black','Silver','Gray','Blue','Other']],
                    'touchscreen' => ['type' => 'boolean', 'required' => false],
                ],
            ],
            't-shirts' => [
                'template_name' => 'T-Shirt Specs v1',
                'specification_fields' => [
                    'size'      => ['type' => 'select', 'required' => true, 'options' => ['XS','S','M','L','XL','2XL']],
                    'material'  => ['type' => 'select', 'required' => true, 'options' => ['Cotton','Polyester','Blend']],
                    'color'     => ['type' => 'select', 'required' => true, 'options' => ['Black','White','Red','Blue','Green','Yellow']],
                    'fit'       => ['type' => 'select', 'required' => false, 'options' => ['Regular','Slim','Oversized']],
                    'care'      => ['type' => 'multi_select', 'required' => false, 'options' => ['Machine Wash','Hand Wash','Do Not Bleach','Tumble Dry Low']],
                ],
            ],
            'mugs' => [
                'template_name' => 'Mug Specs v1',
                'specification_fields' => [
                    'capacity_ml'     => ['type' => 'number', 'required' => true, 'min' => 100, 'max' => 1000, 'step' => 50],
                    'material'        => ['type' => 'select', 'required' => true, 'options' => ['Ceramic','Glass','Stainless Steel','Enamel']],
                    'color'           => ['type' => 'select', 'required' => false, 'options' => ['White','Black','Red','Blue','Green']],
                    'microwave_safe'  => ['type' => 'boolean', 'required' => false],
                    'dishwasher_safe' => ['type' => 'boolean', 'required' => false],
                ],
            ],
        ];

        foreach ($defs as $slug => $tpl) {
            $category = Category::where('slug', $slug)->first();
            if (!$category) continue;


            CategorySpecificationTemplate::where('category_id', $category->id)->update(['is_active' => false]);

            CategorySpecificationTemplate::create([
                'category_id'          => $category->id,
                'template_name'        => $tpl['template_name'],
                'specification_fields' => $tpl['specification_fields'],
                'is_active'            => true,
            ]);
        }
    }
}
