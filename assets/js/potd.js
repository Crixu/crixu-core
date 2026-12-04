(function () {
  document.querySelectorAll('.crixu-ai-panel').forEach((panel) => {
    let activeFmt = 'mastodon';
    const status = panel.querySelector('.crixu-ai-status');
    const chatgpt = panel.querySelector('[data-action="chatgpt"]');
    const claude = panel.querySelector('[data-action="claude"]');

    function currentPrompt() {
      return activeFmt === 'blog'
        ? panel.getAttribute('data-prompt-blog')
        : panel.getAttribute('data-prompt-mastodon');
    }

    function syncLinks() {
      const encoded = encodeURIComponent(currentPrompt());
      if (chatgpt) chatgpt.href = 'https://chatgpt.com/?q=' + encoded;
      if (claude) claude.href = 'https://claude.ai/new?q=' + encoded;
    }

    panel.querySelectorAll('.crixu-fmt-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        panel.querySelectorAll('.crixu-fmt-btn').forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        activeFmt = btn.getAttribute('data-fmt') || 'mastodon';
        syncLinks();
      });
    });

    const copyBtn = panel.querySelector('[data-action="copy"]');
    if (copyBtn) {
      copyBtn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(currentPrompt());
          if (status) status.textContent = '✅ Interview prompt copied — paste it into any AI!';
        } catch (e) {
          if (status) status.textContent = '⚠️ Clipboard blocked — use ChatGPT or Claude links.';
        }
      });
    }
  });
})();
