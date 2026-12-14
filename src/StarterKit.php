<?php

namespace Drupal\guswds;

use Drupal\Core\Theme\StarterKitInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Post-processes themes generated from Gesso USWDS.
 */
final class StarterKit implements StarterKitInterface {

  /**
   * {@inheritdoc}
   *
   * Core replaces "guswds" in the files it edits, but skips the files listed
   * under "no_edit" in guswds.starterkit.yml. Update the few references in
   * those files that need the new machine name. Names that belong to the Gesso
   * Helper module (gesso_helper, gesso_icon, drupalSettings.gesso, etc.) do not
   * contain "guswds", so core leaves them alone.
   */
  public static function postProcess(string $working_dir, string $machine_name, string $theme_name): void {
    // Core's "**" globs do not match dot-directories, so the "node_modules/**"
    // entry in guswds.starterkit.yml misses node_modules/.cache (created by
    // Storybook). Remove the whole directory.
    (new Filesystem())->remove("$working_dir/node_modules");

    // Storybook resolves SDC component IDs (e.g. "guswds:button") through a
    // Twig namespace named after the theme. Core rewrites the IDs in the Twig
    // files, so the namespace in this (otherwise unedited) file must match.
    self::replaceInFile("$working_dir/.storybook/main.js", [
      "guswds: resolve(__dirname, '../', 'components')" => "{$machine_name}: resolve(__dirname, '../', 'components')",
    ]);

    // The macro file is not edited or renamed (it is imported by name), but it
    // includes SDC components by ID.
    self::replaceInFile("$working_dir/source/01-global/gesso.macro.twig", [
      "'guswds:" => "'{$machine_name}:",
    ]);

    // The component generator's template declares the theme's global library
    // as a dependency of each new component.
    self::replaceInFile("$working_dir/lib/component-generator/templates/ComponentYml.hbs", [
      "- guswds/global" => "- {$machine_name}/global",
    ]);

    // The original theme always exists at generation time, so a second copy of
    // the Gesso Helper module is expected until it is removed.
    fwrite(STDERR, "\nNOTE: The gesso_helper module was copied into $machine_name unchanged. Only one copy of\n"
      . "gesso_helper may exist in your codebase. Delete the original guswds theme (or its gesso_helper\n"
      . "directory) before enabling $machine_name.\n\n");
  }

  /**
   * Applies literal string replacements to a file, if it exists.
   *
   * @param string $path
   *   The file path.
   * @param array<string, string> $replacements
   *   Search strings mapped to their replacements.
   */
  private static function replaceInFile(string $path, array $replacements): void {
    if (!is_file($path)) {
      return;
    }
    $contents = file_get_contents($path);
    $updated = str_replace(array_keys($replacements), array_values($replacements), $contents);
    if ($updated !== $contents) {
      file_put_contents($path, $updated);
    }
  }

}
