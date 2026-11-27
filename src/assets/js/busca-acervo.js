(() => {
  const form = document.querySelector('.search-form');
  const input = form ? form.querySelector('input[name="q"]') : null;
  const tbody = document.querySelector('.table-wrap tbody');
  const paginationSummary = document.querySelector('.pagination span');

  if (!form || !input || !tbody) {
    return;
  }

  let timer = null;
  let controller = null;

  const escapeHtml = (text) =>
    String(text ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');

  const renderTable = (data) => {
    const books = Array.isArray(data.books) ? data.books : [];
    const csrf = String(data.csrf ?? '');

    if (books.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="muted">Nenhum livro encontrado para esse termo.</td>
        </tr>
      `;
      if (paginationSummary) {
        paginationSummary.textContent = 'Exibindo 0 registro(s)';
      }
      return;
    }

    tbody.innerHTML = books
      .map((book) => {
        const deleteButton = book.can_delete
          ? `
            <form method="post" onsubmit="return confirm('Excluir este livro?')">
              <input type="hidden" name="csrf" value="${escapeHtml(csrf)}">
              <input type="hidden" name="action" value="book-delete">
              <input type="hidden" name="id" value="${Number(book.id)}">
              <button class="link-danger" type="submit">Excluir</button>
            </form>
          `
          : '';

        return `
          <tr>
            <td>
              <div class="book-cell">
                <img src="${escapeHtml(book.capa_url)}" alt="">
                <span class="book-title">${escapeHtml(book.titulo)}</span>
              </div>
            </td>
            <td>${escapeHtml(book.autor)}</td>
            <td><span class="category-pill">${escapeHtml(book.categoria)}</span></td>
            <td>${escapeHtml(book.preco_formatado)}</td>
            <td>${Number(book.quantidade)}</td>
            <td class="actions">
              <a href="admin.php?view=book-form&amp;id=${Number(book.id)}">Editar</a>
              ${deleteButton}
            </td>
          </tr>
        `;
      })
      .join('');

    if (paginationSummary) {
      paginationSummary.textContent = `Exibindo ${books.length} resultado(s) em tempo real`;
    }
  };

  const fetchBooks = async (term) => {
    if (controller) {
      controller.abort();
    }
    controller = new AbortController();

    const sortField = form.querySelector('input[name="sort"]');
    const dirField = form.querySelector('input[name="dir"]');

    const params = new URLSearchParams({
      q: term,
      sort: sortField ? sortField.value : 'id',
      dir: dirField ? dirField.value : 'desc',
    });

    try {
      const response = await fetch(`api/buscar.php?${params.toString()}`, {
        signal: controller.signal,
        headers: { 'X-Requested-With': 'fetch' },
      });

      if (!response.ok) {
        return;
      }

      const data = await response.json();
      renderTable(data);
    } catch (err) {
      if (err.name !== 'AbortError') {
        console.error('Falha na busca assíncrona:', err);
      }
    }
  };

  input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      fetchBooks(input.value.trim());
    }, 200);
  });

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    fetchBooks(input.value.trim());
  });
})();
