/**
 * « WAYLISS Booking » block — editor script without build step (wp.element.createElement, no JSX).
 * The preview is rendered by the server (ServerSideRender → render.php, static preview).
 */
;(function (wp) {
  'use strict'

  var el = wp.element.createElement
  var __ = wp.i18n.__
  var blockEditor = wp.blockEditor
  var components = wp.components
  var ServerSideRender = wp.serverSideRender
  var data = window.waylissBookingEditor || {
    connected: false,
    embedAllowed: false,
    links: [],
    locales: [],
    settingsUrl: '',
  }

  var LOCALE_NAMES = {
    fr: __('French', 'wayliss-booking'),
    en: __('English', 'wayliss-booking'),
    ar: __('Arabic', 'wayliss-booking'),
  }

  function linkOptions(current) {
    var options = [{ label: __('Main Booking Link', 'wayliss-booking'), value: '' }]
    var found = current === ''
    data.links.forEach(function (link) {
      if (link.code === current) found = true
      options.push({ label: link.name + ' (' + link.code + ')', value: link.code })
    })
    if (!found) {
      options.push({
        label: current + ' — ' + __('unavailable', 'wayliss-booking'),
        value: current,
      })
    }
    return options
  }

  function langOptions() {
    var options = [{ label: __('Default language', 'wayliss-booking'), value: '' }]
    data.locales.forEach(function (locale) {
      options.push({ label: LOCALE_NAMES[locale] || locale, value: locale })
    })
    return options
  }

  wp.blocks.registerBlockType('wayliss-booking/booking', {
    edit: function (props) {
      var attributes = props.attributes
      var setAttributes = props.setAttributes
      var blockProps = blockEditor.useBlockProps()

      var controls = el(
        blockEditor.InspectorControls,
        null,
        el(
          components.PanelBody,
          { title: __('Booking Link', 'wayliss-booking'), initialOpen: true },
          el(components.SelectControl, {
            label: __('Display', 'wayliss-booking'),
            value: attributes.mode,
            options: [
              {
                label: __('Button (opens the form in a window)', 'wayliss-booking'),
                value: 'button',
              },
              { label: __('Embedded form', 'wayliss-booking'), value: 'form' },
              { label: __('Link', 'wayliss-booking'), value: 'link' },
            ],
            onChange: function (value) {
              setAttributes({ mode: value })
            },
            __nextHasNoMarginBottom: true,
          }),
          el(components.SelectControl, {
            label: __('Smart Link', 'wayliss-booking'),
            value: attributes.link,
            options: linkOptions(attributes.link),
            onChange: function (value) {
              setAttributes({ link: value })
            },
            __nextHasNoMarginBottom: true,
          }),
          el(components.SelectControl, {
            label: __('Language', 'wayliss-booking'),
            value: attributes.lang,
            options: langOptions(),
            help: __(
              'Applied to the booking page opened by the link. The embedded form follows the language set in your WAYLISS space.',
              'wayliss-booking',
            ),
            onChange: function (value) {
              setAttributes({ lang: value })
            },
            __nextHasNoMarginBottom: true,
          }),
          attributes.mode !== 'form'
            ? el(components.TextControl, {
                label: __('Button label', 'wayliss-booking'),
                value: attributes.label,
                maxLength: 60,
                placeholder: __('Book my transfer', 'wayliss-booking'),
                onChange: function (value) {
                  setAttributes({ label: value })
                },
                __nextHasNoMarginBottom: true,
              })
            : null,
          attributes.mode === 'form' && data.connected && !data.embedAllowed
            ? el(
                components.Notice,
                { status: 'warning', isDismissible: false },
                __(
                  'This site is not allowed to embed the form: a button opening the booking page is displayed instead.',
                  'wayliss-booking',
                ),
              )
            : null,
        ),
      )

      var body = data.connected
        ? el(ServerSideRender, { block: 'wayliss-booking/booking', attributes: attributes })
        : el(
            components.Placeholder,
            {
              icon: 'car',
              label: __('WAYLISS Booking', 'wayliss-booking'),
              instructions: __(
                'Connect this site to WAYLISS first (Settings → WAYLISS Booking).',
                'wayliss-booking',
              ),
            },
            data.settingsUrl
              ? el(
                  components.Button,
                  { variant: 'secondary', href: data.settingsUrl },
                  __('Open the settings', 'wayliss-booking'),
                )
              : null,
          )

      return el('div', blockProps, controls, body)
    },
    save: function () {
      return null
    },
  })
})(window.wp)
