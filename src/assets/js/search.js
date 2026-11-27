(() => {
  const input = document.querySelector('#searchInput');
  const rows = document.querySelector('#bookRows');
  const feedback = document.querySelector('#searchFeedback');

  if (!input || !rows) return;

  let debounceTimer;
  let activeController;

  const formatCurrency = (value) => {
    const numeric = Number(value);
    const safeValue = Number.isFinite(numeric) ? numeric : 0;
    return safeValue.toLocaleString('pt-BR', {
      style: 'currency',
      currency: 'BRL',
    });
  };

  function createCell(textContent) {
    const td = document.createElement('td');
    td.textContent = textContent;
    return td;
  }

  function createEmptyRow(colSpan = 6, message = 'Nenhum livro encontrado.') {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = colSpan;
    td.textContent = message;
    tr.append(td);
    return tr;
  }

  function buildBookRow(book) {
    const tr = document.createElement('tr');
    const stock = Number(book.quantidade) || 0;

    tr.append(
      createCell(book.titulo),
      createCell(book.autor),
      createCell(book.categoria),
      createCell(formatCurrency(book.preco)),
      createCell(stock)
    );

    const actionCell = document.createElement('td');
    const editLink = document.createElement('a');
    editLink.textContent = 'Editar';
    editLink.href = `editar.php?id=${encodeURIComponent(book.id)}`;
    actionCell.append(editLink);

    tr.append(actionCell);
    return tr;
  }

  function renderRows(books) {
    rows.replaceChildren();

    if (!Array.isArray(books) || books.length === 0) {
      rows.append(createEmptyRow());
      return;
    }

    const fragment = document.createDocumentFragment();
    books.forEach((book) => {
      fragment.append(buildBookRow(book));
    });
    rows.append(fragment);
  }

  function updateFeedback(message) {
    if (feedback) {
      feedback.textContent = message;
    }
  }

  async function searchBooks() {
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    const term = input.value.trim();
    const url = `../api/buscar.php?q=${encodeURIComponent(term)}`;

    rows.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal: activeController.signal,
      });

      if (!response.ok) {
        throw new Error(`Falha na pesquisa: ${response.status}`);
      }

      const data = await response.json();
      renderRows(data);
      updateFeedback(`${Array.isArray(data) ? data.length : 0} resultado(s) nesta busca.`);
    } catch (error) {
      if (error.name === 'AbortError') return;
      updateFeedback('Não foi possível atualizar a busca. Tente novamente.');
    } finally {
      if (!activeController?.signal.aborted) {
        rows.removeAttribute('aria-busy');
      }
    }
  }

  input.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(searchBooks, 250);
  });
})();