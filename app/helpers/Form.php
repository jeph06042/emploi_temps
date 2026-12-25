<?php
declare(strict_types=1);

namespace App\Helpers;

/** Rendu HTML des champs de formulaire à partir des mêmes définitions que le Validator. */
final class Form
{
    private const INPUT = 'w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-navy-500 focus:ring-2 focus:ring-gold-300';

    /** Rend une liste de champs dans une grille ; une clé "section" insère un intertitre. */
    public static function champs(array $defs, array $valeurs, array $erreurs): string
    {
        $html = '<div class="grid gap-x-5 gap-y-4 md:grid-cols-2">';
        foreach ($defs as $nom => $def) {
            if (!empty($def['section'])) {
                $html .= '<h3 class="md:col-span-2 mt-3 border-b border-slate-200 pb-2 text-sm font-bold text-navy-800">' . e($def['section']) . '</h3>';
            }
            $html .= self::champ($nom, $def, $valeurs, $erreurs);
        }
        return $html . '</div>';
    }

    public static function champ(string $nom, array $def, array $valeurs, array $erreurs): string
    {
        $type   = $def['type'] ?? 'text';
        $id     = 'f_' . $nom;
        $valeur = $valeurs[$nom] ?? ($def['default'] ?? null);
        $erreur = $erreurs[$nom] ?? null;
        $requis = !empty($def['required']) && empty($def['depends']);
        $classe = self::INPUT . ' ' . ($erreur ? 'border-rose-400' : 'border-slate-300');
        $large  = ($def['full'] ?? false) || $type === 'multi';

        $attr = ' id="' . $id . '" name="' . e($nom) . '"' . ($requis ? ' required' : '')
              . ($erreur ? ' aria-invalid="true"' : '') . ' aria-describedby="' . $id . '_aide"';

        switch ($type) {
            case 'checkbox':
                $coche = in_array((string) $valeur, ['1', 'on', 'true'], true);
                $controle = '<label class="flex items-start gap-3 text-sm text-slate-700"><input type="checkbox" value="1"' . ($coche ? ' checked' : '')
                    . ' id="' . $id . '" name="' . e($nom) . '" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-navy-700 focus:ring-gold-300">'
                    . '<span><span class="font-semibold text-navy-900">' . e($def['label']) . '</span>'
                    . (!empty($def['hint']) ? '<span class="block text-xs text-slate-500">' . e($def['hint']) . '</span>' : '') . '</span></label>';
                return self::enveloppe($nom, $def, $valeurs, $controle . self::erreur($id, $erreur), true);

            case 'select':
                $options = '<option value="">— Sélectionner —</option>';
                foreach ($def['options'] ?? [] as $v => $l) {
                    $options .= '<option value="' . e($v) . '"' . ((string) $valeur === (string) $v && $valeur !== null && $valeur !== '' ? ' selected' : '') . '>' . e($l) . '</option>';
                }
                $controle = '<select' . $attr . ' class="' . $classe . '">' . $options . '</select>';
                break;

            case 'multi':
                $choisis  = array_map('strval', is_array($valeur) ? $valeur : []);
                $controle = '<div class="grid gap-2 rounded-lg border ' . ($erreur ? 'border-rose-400' : 'border-slate-300') . ' bg-white p-3 sm:grid-cols-2" id="' . $id . '">';
                foreach ($def['options'] ?? [] as $v => $l) {
                    $controle .= '<label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="' . e($nom) . '[]" value="' . e($v) . '"'
                        . (in_array((string) $v, $choisis, true) ? ' checked' : '') . ' class="h-4 w-4 rounded border-slate-300 text-navy-700 focus:ring-gold-300">' . e($l) . '</label>';
                }
                if (empty($def['options'])) {
                    $controle .= '<p class="text-sm text-slate-500">Aucun élément disponible.</p>';
                }
                $controle .= '</div>';
                break;

            default:
                $html5  = ['number' => 'number', 'date' => 'date', 'time' => 'time'][$type] ?? (($def['format'] ?? '') === 'email' ? 'email' : 'text');
                $val    = is_scalar($valeur) ? (string) $valeur : '';
                if ($type === 'time') {
                    $val = substr($val, 0, 5);
                }
                $extra  = $type === 'number' ? ' min="' . (int) ($def['min'] ?? 0) . '" max="' . (int) ($def['max'] ?? 1000000) . '"' : '';
                $extra .= $type === 'text' ? ' maxlength="' . (int) ($def['max'] ?? 255) . '"' : '';
                $extra .= isset($def['autocomplete']) ? ' autocomplete="' . e($def['autocomplete']) . '"' : '';
                $extra .= isset($def['placeholder']) ? ' placeholder="' . e($def['placeholder']) . '"' : '';
                $controle = '<input type="' . $html5 . '"' . $attr . $extra . ' value="' . e($val) . '" class="' . $classe . '">';
        }

        $contenu = '<label for="' . $id . '" class="mb-1.5 block text-sm font-semibold text-navy-900">' . e($def['label'])
                 . ($requis ? ' <span class="text-rose-500" aria-hidden="true">*</span>' : '') . '</label>'
                 . $controle
                 . (!empty($def['hint']) ? '<p id="' . $id . '_aide" class="mt-1 text-xs text-slate-500">' . e($def['hint']) . '</p>' : '')
                 . self::erreur($id, $erreur, $requis);
        return self::enveloppe($nom, $def, $valeurs, $contenu, $large);
    }

    private static function erreur(string $id, ?string $erreur, bool $requis = false): string
    {
        $html = $requis ? '<p data-error-for="' . $id . '" class="mt-1 hidden text-xs text-rose-600">Ce champ est obligatoire.</p>' : '';
        return $html . ($erreur ? '<p class="mt-1 text-xs font-medium text-rose-600" role="alert">' . e($erreur) . '</p>' : '');
    }

    /** Enveloppe : pleine largeur, et affichage conditionnel via "depends" => champ | [champ, valeur]. */
    private static function enveloppe(string $nom, array $def, array $valeurs, string $contenu, bool $large): string
    {
        $classes = $large ? 'md:col-span-2' : '';
        $attrs   = '';
        if (!empty($def['depends'])) {
            [$cible, $attendu] = is_array($def['depends']) ? $def['depends'] : [$def['depends'], null];
            $actuel  = $valeurs[$cible] ?? null;
            $visible = $attendu === null ? in_array((string) $actuel, ['1', 'on', 'true'], true) : (string) $actuel === (string) $attendu;
            $attrs   = ' data-depends="' . e($cible) . '"' . ($attendu !== null ? ' data-depends-value="' . e($attendu) . '"' : '');
            $classes .= $visible ? '' : ' hidden';
        }
        return '<div class="' . trim($classes) . '"' . $attrs . '>' . $contenu . '</div>';
    }

    /** Champ de filtre compact (liste). */
    public static function filtre(string $nom, array $def, array $valeurs): string
    {
        $def['required'] = false;
        // Dans les filtres, l'aide (« Nom, e-mail ou matricule ») s'affiche dans la zone de texte.
        if (!empty($def['hint']) && ($def['type'] ?? 'text') === 'text') {
            $def['placeholder'] = $def['hint'];
            unset($def['hint']);
        }
        return self::champ($nom, $def, $valeurs, []);
    }
}
