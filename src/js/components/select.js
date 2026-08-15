import TomSelect from "tom-select";
import "tom-select/dist/css/tom-select.bootstrap5.css";

import {
  computePosition,
  autoUpdate,
  flip,
  shift,
  size,
  offset,
} from "@floating-ui/dom";

export function initCustomSelects() {
  document.querySelectorAll(".form-select").forEach((select) => {
    if (select.multiple) return;
    if (select.tomselect) return;

    let tomSelectInstance;

    tomSelectInstance = new TomSelect(select, {
      create: false,
      allowEmptyOption: true,
      maxOptions: null,

      // Keeps dropdown outside table/modal layout
      dropdownParent: "body",

      // Makes it act like a normal select, not searchable
      controlInput: null,
      searchField: [],

      render: {
        option(data, escape) {
          return `<div>${escape(data.text)}</div>`;
        },
        item(data, escape) {
          return `<div>${escape(data.text)}</div>`;
        },
      },

      onDropdownOpen() {
        startFloatingDropdown(tomSelectInstance);
      },

      onDropdownClose() {
        stopFloatingDropdown(tomSelectInstance);
      },
    });

    select.dugoRefreshCustomSelect = () => {
      const selectedValue = select.value;

      tomSelectInstance.clearOptions();

      Array.from(select.options).forEach((option) => {
        tomSelectInstance.addOption({
          value: option.value,
          text: option.textContent,
          disabled: option.disabled,
        });
      });

      tomSelectInstance.refreshOptions(false);
      tomSelectInstance.setValue(selectedValue, true);
      tomSelectInstance.refreshItems();
    };
  });
}

function startFloatingDropdown(tomSelect) {
  stopFloatingDropdown(tomSelect);

  const reference = tomSelect.wrapper;
  const dropdown = tomSelect.dropdown;

  dropdown.style.position = "fixed";
  dropdown.style.zIndex = "3000";

  const updatePosition = () => {
    computePosition(reference, dropdown, {
      strategy: "fixed",
      placement: "bottom-start",
      middleware: [
        offset(4),

        // This makes it open upward when near the bottom
        flip({
          padding: 8,
        }),

        // Keeps it inside the viewport horizontally
        shift({
          padding: 8,
        }),

        // Controls dropdown width and height
        size({
          padding: 8,
          apply({ availableHeight, rects, elements }) {
            const height = Math.max(80, Math.min(240, availableHeight));

            Object.assign(elements.floating.style, {
              width: `${rects.reference.width}px`,
              maxHeight: `${height}px`,
            });

            const content = elements.floating.querySelector(
              ".ts-dropdown-content",
            );

            if (content) {
              content.style.maxHeight = `${height}px`;
              content.style.overflowY = "auto";
            }
          },
        }),
      ],
    }).then(({ x, y }) => {
      Object.assign(dropdown.style, {
        left: `${x}px`,
        top: `${y}px`,
      });
    });
  };

  tomSelect._dugoFloatingCleanup = autoUpdate(
    reference,
    dropdown,
    updatePosition,
  );

  updatePosition();
}

function stopFloatingDropdown(tomSelect) {
  if (tomSelect && tomSelect._dugoFloatingCleanup) {
    tomSelect._dugoFloatingCleanup();
    tomSelect._dugoFloatingCleanup = null;
  }
}
