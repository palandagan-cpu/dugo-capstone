const FALLBACK_REPLY =
  "Sorry, I cannot answer right now. Please try again later or contact PRC Camarines Sur for assistance.";

export async function fetchReply({ chatUrl, csrfName, csrfHash, message }) {
  const body = new URLSearchParams();
  body.set("message", message);

  if (csrfName && csrfHash) {
    body.set(csrfName, csrfHash);
  }

  try {
    const response = await fetch(chatUrl, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        Accept: "application/json",
      },
      body: body.toString(),
    });

    if (!response.ok) {
      const errorPayload = await response.json().catch(() => null);
      const errorMessage =
        errorPayload?.message || FALLBACK_REPLY;
      const errCsrfName = errorPayload?.csrf?.name ?? csrfName;
      const errCsrfHash = errorPayload?.csrf?.hash ?? csrfHash;
      return { reply: errorMessage, csrfName: errCsrfName, csrfHash: errCsrfHash };
    }

    const payload = await response.json();

    const newCsrfName = payload.csrf?.name ?? csrfName;
    const newCsrfHash = payload.csrf?.hash ?? csrfHash;

    const reply =
      payload.success &&
      typeof payload.reply === "string" &&
      payload.reply !== ""
        ? payload.reply
        : FALLBACK_REPLY;

    return { reply, csrfName: newCsrfName, csrfHash: newCsrfHash };
  } catch {
    return { reply: FALLBACK_REPLY, csrfName, csrfHash };
  }
}
