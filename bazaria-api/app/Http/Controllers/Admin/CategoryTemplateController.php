<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\CategorySpecificationTemplate as CategoryTemplate;

class CategoryTemplateController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int)$request->query('per_page', 20), 100));
        $categoryId = $request->query('category_id');

        $q = CategoryTemplate::query()
            ->when($categoryId, fn($qq) => $qq->where('category_id', $categoryId))
            ->with('category:id,name,slug')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($q);
    }

    public function show(CategoryTemplate $template)
    {
        $template->load('category:id,name,slug');
        return response()->json($template);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id'          => ['required','integer','exists:categories,id'],
            'template_name'        => ['required','string','max:255'],
            'specification_fields' => ['required','array'],
            'is_active'            => ['nullable','boolean'],
        ]);

        $flat = $this->validateAndNormalizeSpecFlat($data['specification_fields']);

        $tpl = CategoryTemplate::create([
            'category_id'          => (int)$data['category_id'],
            'template_name'        => $data['template_name'],
            'specification_fields' => $flat, 
            'is_active'            => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);

        return response()->json($tpl, 201);
    }

    public function update(Request $request, CategoryTemplate $template)
    {
        $data = $request->validate([
            'category_id'          => ['sometimes','required','integer','exists:categories,id'],
            'template_name'        => ['sometimes','required','string','max:255'],
            'specification_fields' => ['sometimes','required','array'],
            'is_active'            => ['sometimes','nullable','boolean'],
        ]);

        if (array_key_exists('category_id', $data)) {
            $template->category_id = (int)$data['category_id'];
        }
        if (array_key_exists('template_name', $data)) {
            $template->template_name = $data['template_name'];
        }
        if (array_key_exists('specification_fields', $data)) {
            $template->specification_fields = $this->validateAndNormalizeSpecFlat($data['specification_fields']);
        }
        if (array_key_exists('is_active', $data)) {
            $template->is_active = isset($data['is_active']) ? (int)$data['is_active'] : $template->is_active;
        }

        $template->save();

        return response()->json($template);
    }

    public function destroy(CategoryTemplate $template)
    {
        $template->delete();
        return response()->json(['message' => 'Deleted']);
    }


    private function validateAndNormalizeSpecFlat(array $spec): array
    {
        foreach (['category','shared_fields','variant_axes'] as $forbidden) {
            if (array_key_exists($forbidden, $spec)) {
                throw ValidationException::withMessages([
                    'specification_fields' => ["Top-level key \"$forbidden\" is not allowed. Use flat field map."],
                ]);
            }
        }

        if ($this->isListArray($spec)) {
            throw ValidationException::withMessages([
                'specification_fields' => ['Spec must be an object map, not a list.'],
            ]);
        }

        $out = [];
        foreach ($spec as $key => $cfg) {
            if (!is_string($key) || $key === '' || mb_strlen($key) > 64) {
                throw ValidationException::withMessages([
                    'specification_fields' => ["Invalid field key."],
                ]);
            }

            if (!is_array($cfg)) {
                throw ValidationException::withMessages([
                    "specification_fields.$key" => ['Must be an object.'],
                ]);
            }

            
            $type = strtolower((string)($cfg['type'] ?? 'string'));
            $type = match ($type) {
                'text' => 'string',
                'enum' => 'select',
                'bool' => 'boolean',
                'checkbox' => 'boolean',
                'int','integer','decimal','numeric' => 'number',
                default => $type,
            };

            $allowed = ['string','select','multi_select','number','boolean'];
            if (!in_array($type, $allowed, true)) {
                throw ValidationException::withMessages([
                    "specification_fields.$key.type" => ["Unsupported type \"$type\"."],
                ]);
            }

            $required = (bool)($cfg['required'] ?? false);

            $norm = ['type' => $type, 'required' => $required];

            if ($type === 'select' || $type === 'multi_select') {
                $opts = $cfg['options'] ?? [];
                if (!is_array($opts) || empty($opts)) {
                    throw ValidationException::withMessages([
                        "specification_fields.$key.options" => ['Options array required for select/multi_select.'],
                    ]);
                }
                $opts = array_values(array_unique(array_map(
                    fn($v) => is_string($v) ? trim($v) : (string)$v,
                    $opts
                )));
                $opts = array_values(array_filter($opts, fn($v) => $v !== ''));
                if (empty($opts)) {
                    throw ValidationException::withMessages([
                        "specification_fields.$key.options" => ['Options cannot be empty after normalization.'],
                    ]);
                }
                $norm['options'] = $opts;

                $isAxis = !empty($cfg['variant_axis']);
                if ($isAxis) {
                    $norm['variant_axis'] = true;
                    $codeMap = $cfg['code_map'] ?? [];
                    if (!is_array($codeMap) || empty($codeMap)) {
                        $codeMap = $this->buildCodeMap($opts);
                    }
                    $cleanMap = [];
                    foreach ($opts as $opt) {
                        $code = (string)($codeMap[$opt] ?? '');
                        $cleanMap[$opt] = $code !== '' ? $code : $this->buildCode($opt);
                    }
                    $norm['code_map'] = $cleanMap;
                }
            }

            if ($type === 'number') {
                foreach (['min','max','step'] as $k) {
                    if (isset($cfg[$k]) && is_numeric($cfg[$k])) {
                        $norm[$k] = $cfg[$k] + 0;
                    }
                }
            }

            $out[$key] = $norm;
        }

        return $out;
    }

    private function isListArray(array $a): bool
    {
        $i = 0;
        foreach ($a as $k => $_) {
            if ($k !== $i++) return false;
        }
        return true;
    }

    private function buildCodeMap(array $options): array
    {
        $map = [];
        foreach ($options as $opt) {
            $map[$opt] = $this->buildCode($opt);
        }
        return $map;
    }

    private function buildCode(string $opt): string
    {
        if (preg_match('/^\d+$/', $opt)) {
            return str_pad($opt, 2, '0', STR_PAD_LEFT);
        }
        $parts = preg_split('/\s+/', $opt);
        $abbr = substr(implode('', array_map(
            fn($w) => strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $w), 0, 3)),
            $parts
        )), 0, 3);
        return $abbr !== '' ? $abbr : strtoupper(substr($opt, 0, 3));
        }
}
