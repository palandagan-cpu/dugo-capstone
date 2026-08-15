import { fetchReply } from "./api";
import { appendMessage, showTyping, hideTyping, initAutoResize } from "./ui";

export function initChatbot() {
  const chatbotToggle = document.getElementById("chatbotToggle");
  const chatbotWindow = document.getElementById("chatbotWindow");
  const chatbotClose = document.getElementById("chatbotClose");
  const chatbotBody = document.getElementById("chatbotBody");
  const chatbotForm = document.getElementById("chatbotForm");
  const chatbotInput = document.getElementById("chatbotInput");

  if (
    !chatbotToggle ||
    !chatbotWindow ||
    !chatbotClose ||
    !chatbotBody ||
    !chatbotForm ||
    !chatbotInput
  ) {
    return;
  }

  const chatUrl = chatbotWindow.dataset.chatUrl || "/chatbot/ask";
  let csrfName = chatbotWindow.dataset.csrfName || "";
  let csrfHash = chatbotWindow.dataset.csrfHash || "";
  let isSending = false;

  const sendBtn = chatbotForm.querySelector("button");

  const updateSendState = () => {
    if (sendBtn) {
      sendBtn.disabled = isSending;
    }
    chatbotInput.disabled = isSending;
  };

  const toggleChat = () => {
    const isOpen = chatbotWindow.classList.toggle("show");
    const icon = chatbotToggle.querySelector("i");

    if (icon) {
      icon.className = isOpen ? "fa-solid fa-xmark" : "fa-solid fa-message";
    }

    if (isOpen) {
      chatbotInput.focus();
    }
  };

  const collapseSuggestions = () => {
    const wrap = document.getElementById("chatbotSuggestionsWrap");
    const suggestToggle = document.getElementById("chatbotSuggestToggle");

    if (wrap && !wrap.classList.contains("collapsed")) {
      wrap.classList.add("collapsed");

      if (suggestToggle) {
        suggestToggle.classList.remove("d-none");
      }
    }
  };

  const sendMessage = async (questionText) => {
    if (isSending) {
      return;
    }

    isSending = true;
    updateSendState();
    appendMessage(chatbotBody, questionText, "user");
    collapseSuggestions();
    showTyping(chatbotBody);

    const result = await fetchReply({
      chatUrl,
      csrfName,
      csrfHash,
      message: questionText,
    });

    hideTyping(chatbotBody);
    appendMessage(chatbotBody, result.reply, "bot");

    csrfName = result.csrfName;
    csrfHash = result.csrfHash;
    chatbotWindow.dataset.csrfName = csrfName;
    chatbotWindow.dataset.csrfHash = csrfHash;

    isSending = false;
    updateSendState();
    chatbotInput.focus();
  };

  chatbotToggle.addEventListener("click", toggleChat);
  chatbotClose.addEventListener("click", toggleChat);

  const suggestToggle = document.getElementById("chatbotSuggestToggle");

  if (suggestToggle) {
    suggestToggle.addEventListener("click", () => {
      const wrap = document.getElementById("chatbotSuggestionsWrap");

      if (wrap) {
        wrap.classList.toggle("collapsed");
      }
    });
  }

  chatbotBody.addEventListener("click", (event) => {
    const pill = event.target.closest(".chatbot-suggest-pill");

    if (!pill) {
      return;
    }

    const question = pill.getAttribute("data-question");

    if (question) {
      sendMessage(question);
    }
  });

  chatbotForm.addEventListener("submit", (event) => {
    event.preventDefault();
  });

  const sendFromInput = () => {
    const value = chatbotInput.value.trim();

    if (value === "" || isSending) {
      return;
    }

    chatbotInput.value = "";
    chatbotInput.style.height = "auto";
    sendMessage(value);
  };

  chatbotInput.addEventListener("keydown", (event) => {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();
      sendFromInput();
    }
  });

  initAutoResize(chatbotInput);

  if (sendBtn) {
    sendBtn.addEventListener("click", (event) => {
      event.preventDefault();
      sendFromInput();
    });
  }
}
