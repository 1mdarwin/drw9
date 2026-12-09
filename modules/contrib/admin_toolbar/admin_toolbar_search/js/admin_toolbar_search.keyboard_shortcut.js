/**
 * @file
 * Admin Toolbar Search behavior for adding a keyboard shortcut.
 */

((Drupal, once) => {
  /**
   * Implements the Admin Toolbar Search configured keyboard shortcut.
   *
   * Depending on whether the search input field is displayed as a toolbar
   * menu tray or as a standalone input field, the behavior will focus on the
   * appropriate element when the keyboard shortcut is triggered.
   *
   * @type {Drupal~behavior}
   *
   * @prop {Drupal~behaviorAttach} attach
   *   Attaches the behavior to focus the search input field with a keyboard
   *   shortcut combination of keys, currently defaults to: 'Alt + a'.
   */
  Drupal.behaviors.adminToolbarSearchKeyboardShortcut = {
    attach: (context) => {
      if (context !== document) {
        return;
      }
      once(
        'admin-toolbar-search-keyboard-shortcut',
        '#toolbar-bar',
        context,
      ).forEach((toolbarBar) => {
        // Shortcut 'Alt + a' will focus on the search form.
        document.addEventListener('keydown', (event) => {
          if (event.altKey && (event.key === 'a' || event.keyCode === 65)) {
            // Get the search tab, which could be missing ('null') if the
            // toolbar item was removed, for example, with an implementation of
            // 'hook_toolbar_alter()'.
            const searchTab = toolbarBar.querySelector(
              '#admin-toolbar-search-tab',
            );
            // Get the search field tab which could be empty ('null') if the
            // setting 'display_menu_item' is enabled.
            const searchFieldTab = toolbarBar.querySelector(
              '.admin-toolbar-search-field-tab',
            );

            // If the search field tab is loaded and the search tab is missing
            // or not visible, based on the toolbar width breakpoint, focus on
            // the search input field directly.
            if (
              searchFieldTab !== null &&
              (searchTab === null ||
                window.getComputedStyle(searchTab).display === 'none')
            ) {
              searchFieldTab
                .querySelector('.admin-toolbar-search-field-input')
                .focus();
            } else if (searchTab !== null) {
              // If the search input field is displayed as a toolbar menu tray
              // and is not visible, toggle its display to focus its field.
              const searchTabToolbarItem =
                searchTab.querySelector('.toolbar-item');
              if (!searchTabToolbarItem.classList.contains('is-active')) {
                searchTabToolbarItem.click();
              }
              searchTab.querySelector('#admin-toolbar-search-input').focus();
            } else {
              // There is nothing to focus on, so let the keystroke through.
              return;
            }
            // Don't transmit the keystroke.
            event.preventDefault();
          }
        });
      });
    },
  };
})(Drupal, once);
