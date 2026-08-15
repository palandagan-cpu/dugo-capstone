import { renderMarkdown } from "./markdown";

export function appendMessage(chatbotBody, text, sender) {
  const bubble = document.createElement("div");
  bubble.className = `chatbot-msg-bubble rounded-3 p-3 ${sender === "bot" ? "bot align-self-start" : "user align-self-end"}`;

  if (sender === "bot") {
    bubble.appendChild(renderMarkdown(text));
  } else {
    bubble.textContent = text;
  }

  const suggestWrap = chatbotBody.querySelector("#chatbotSuggestionsWrap");

  if (suggestWrap) {
    chatbotBody.insertBefore(bubble, suggestWrap);
  } else {
    chatbotBody.appendChild(bubble);
  }

  chatbotBody.scrollTop = chatbotBody.scrollHeight;
}

export function showTyping(chatbotBody) {
  if (chatbotBody.querySelector(".chatbot-typing")) {
    return;
  }

  const wrapper = document.createElement("div");
  wrapper.className =
    "chatbot-msg-bubble bot rounded-3 p-3 align-self-start chatbot-typing";
  const dots = document.createElement("span");
  dots.className = "chatbot-typing-dots";
  dots.appendChild(document.createElement("span"));
  dots.appendChild(document.createElement("span"));
  dots.appendChild(document.createElement("span"));
  wrapper.appendChild(dots);

  const suggestWrap = chatbotBody.querySelector("#chatbotSuggestionsWrap");

  if (suggestWrap) {
    chatbotBody.insertBefore(wrapper, suggestWrap);
  } else {
    chatbotBody.appendChild(wrapper);
  }

  chatbotBody.scrollTop = chatbotBody.scrollHeight;
}

export function hideTyping(chatbotBody) {
  const typing = chatbotBody.querySelector(".chatbot-typing");

  if (typing) {
    typing.remove();
  }
}

export function initAutoResize(textarea) {
  textarea.addEventListener("input", () => {
    textarea.style.height = "auto";
    textarea.style.height = Math.min(textarea.scrollHeight, 80) + "px";
  });
}
