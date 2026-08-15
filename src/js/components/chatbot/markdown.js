const applyInlineFormatting = (parent, text) => {
  const parts = text.split(/(\*\*[^*]+\*\*)/g);

  parts.forEach((part) => {
    if (part.startsWith("**") && part.endsWith("**")) {
      const strong = document.createElement("strong");
      strong.textContent = part.slice(2, -2);
      parent.appendChild(strong);
    } else if (part !== "") {
      parent.appendChild(document.createTextNode(part));
    }
  });
};

export function renderMarkdown(text) {
  const fragment = document.createDocumentFragment();
  const lines = text.split("\n");
  let listItems = [];
  let listType = null;

  const flushList = () => {
    if (listItems.length === 0) {
      return;
    }

    const listEl = document.createElement(listType === "ol" ? "ol" : "ul");
    listEl.className = "chatbot-list mb-1 ps-3";

    listItems.forEach((item) => {
      const li = document.createElement("li");
      li.className = "chatbot-list-item";
      applyInlineFormatting(li, item);
      listEl.appendChild(li);
    });

    fragment.appendChild(listEl);
    listItems = [];
    listType = null;
  };

  lines.forEach((line) => {
    const trimmed = line.trim();

    if (trimmed === "") {
      flushList();
      const spacer = document.createElement("div");
      spacer.className = "chatbot-spacer";
      spacer.style.height = "0.35rem";
      fragment.appendChild(spacer);

      return;
    }

    const unorderedMatch = trimmed.match(/^[\*\-]\s+(.+)$/);

    if (unorderedMatch) {
      if (listType !== "ul") {
        flushList();
      }

      listType = "ul";
      listItems.push(unorderedMatch[1]);

      return;
    }

    const orderedMatch = trimmed.match(/^\d+\.\s+(.+)$/);

    if (orderedMatch) {
      if (listType !== "ol") {
        flushList();
      }

      listType = "ol";
      listItems.push(orderedMatch[1]);

      return;
    }

    const headerMatch = trimmed.match(/^###\s+(.+)$/);

    if (headerMatch) {
      flushList();
      const header = document.createElement("div");
      header.className = "fw-bold mt-2 mb-1";
      applyInlineFormatting(header, headerMatch[1]);
      fragment.appendChild(header);

      return;
    }

    flushList();
    const para = document.createElement("div");
    para.className = "chatbot-para mb-1";
    applyInlineFormatting(para, trimmed);
    fragment.appendChild(para);
  });

  flushList();

  return fragment;
}
