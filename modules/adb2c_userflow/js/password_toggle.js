/**
 * @file
 * Javascript for the modal form.
 */

(function ($, Drupal, drupalSettings) {
  "use strict";

  /**
   * Attaches the adb2cTogglePassword behavior.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.adb2cTogglePassword = {
    attach: function (context) {
      $("#password-toggle").click(function () {
        var passwordField = $(".password-field");
        var currentType = passwordField.attr("type");

        if (currentType === "password") {
          passwordField.attr("type", "text");
          $(this).text("Hide");
          $(this).addClass("hide-password");
        } else {
          passwordField.attr("type", "password");
          $(this).text("Show");
          $(this).removeClass("hide-password");
        }
      });
    },
  };
})(jQuery, Drupal, drupalSettings);
