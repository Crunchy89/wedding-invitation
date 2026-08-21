<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Store per-template CSS/JS as files under public/template/{slug}/
 * and keep only relative paths in invite_templates.
 */
class StoreTemplateAssetsAsPublicPaths extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('css_path', 'invite_templates')) {
            $this->forge->addColumn('invite_templates', [
                'css_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'description',
                ],
                'js_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'css_path',
                ],
            ]);
        }

        $rows = $this->db->table('invite_templates')->get()->getResultArray();
        $root = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'template';
        if (! is_dir($root)) {
            mkdir($root, 0755, true);
        }

        foreach ($rows as $row) {
            $slug = preg_replace('/[^a-z0-9\-]+/i', '-', (string) ($row['slug'] ?? 'template')) ?: 'template';
            $slug = trim(strtolower($slug), '-') ?: ('tpl-' . (int) $row['id']);
            $dir  = $root . DIRECTORY_SEPARATOR . $slug;
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $theme = (string) ($row['theme_key'] ?? 'garden');
            $cssRel = 'template/' . $slug . '/style.css';
            $jsRel  = 'template/' . $slug . '/script.js';
            $cssAbs = $root . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR . 'style.css';
            $jsAbs  = $root . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR . 'script.js';

            $css = trim((string) ($row['css_content'] ?? ''));
            if ($css === '') {
                $css = $this->defaultCssForTheme($theme);
            }
            $js = trim((string) ($row['js_content'] ?? ''));
            if ($js === '') {
                $js = $this->readPublic('js/invite.js');
            }

            file_put_contents($cssAbs, $css);
            file_put_contents($jsAbs, $js);

            $this->db->table('invite_templates')->where('id', (int) $row['id'])->update([
                'css_path'   => $cssRel,
                'js_path'    => $jsRel,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        foreach (['css_content', 'js_content', 'css_filename', 'js_filename'] as $col) {
            if ($this->db->fieldExists($col, 'invite_templates')) {
                $this->forge->dropColumn('invite_templates', $col);
            }
        }
    }

    public function down()
    {
        if (! $this->db->fieldExists('css_content', 'invite_templates')) {
            $this->forge->addColumn('invite_templates', [
                'css_content' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'description',
                ],
                'js_content' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'css_content',
                ],
                'css_filename' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'js_content',
                ],
                'js_filename' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'css_filename',
                ],
            ]);
        }

        foreach (['css_path', 'js_path'] as $col) {
            if ($this->db->fieldExists($col, 'invite_templates')) {
                $this->forge->dropColumn('invite_templates', $col);
            }
        }
    }

    protected function defaultCssForTheme(string $themeKey): string
    {
        $base  = $this->readPublic('css/invite.css');
        $extra = match (strtolower($themeKey)) {
            'ivory'    => $this->readPublic('css/invite-ivory.css'),
            'dusk'     => $this->readPublic('css/invite-dusk.css'),
            'sakura'   => $this->readPublic('css/invite-sakura.css'),
            'midnight' => $this->readPublic('css/invite-midnight.css'),
            default    => '',
        };

        return $extra === '' ? $base : (rtrim($base) . "\n\n/* === theme: {$themeKey} === */\n" . $extra);
    }

    protected function readPublic(string $relative): string
    {
        $path = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);
        if (! is_file($path)) {
            return '';
        }

        return (string) file_get_contents($path);
    }
}
