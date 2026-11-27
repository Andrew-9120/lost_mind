(() => {
  const form = document.querySelector('#storeFilter');
  const grid = document.querySelector('#productGrid');
  if (!form || !grid) return;

  const searchInput = form.querySelector('[name="q"]');
  const categorySelect = form.querySelector('[name="categoria"]');
  if (!searchInput || !categorySelect) return;

  const csrfToken = grid.dataset.csrf || '';
  const placeholderSrc = 'assets/img/cover-placeholder.svg';

  let debounceTimer;
  let activeController;

  const formatPrice = (value) => {
    const numeric = Number(value);
    const safeValue = Number.isFinite(numeric) ? numeric : 0;
    return safeValue.toLocaleString('pt-BR', {
      style: 'currency',
      currency: 'BRL',
    });
  };

  function createElement(tag, className, textContent) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (textContent !== undefined) el.textContent = textContent;
    return el;
  }

  function createHiddenInput(name, value) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    return input;
  }

  function buildBookCard(book) {
    const card = createElement('article', 'product-card');
    const bookUrl = `book.php?id=${encodeURIComponent(book.id)}`;

    const imageLink = document.createElement('a');
    imageLink.href = bookUrl;

    const cover = document.createElement('img');
    cover.src = book.capa ? `uploads/${encodeURIComponent(book.capa)}` : placeholderSrc;
    cover.alt = `Capa de ${book.titulo}`;
    cover.loading = 'lazy';
    imageLink.append(cover);

    const info = createElement('div', 'product-info');
    info.append(createElement('span', 'category-pill', book.categoria));

    const heading = document.createElement('h3');
    const titleLink = document.createElement('a');
    titleLink.href = bookUrl;
    titleLink.textContent = book.titulo;
    heading.append(titleLink);

    const stockCount = Number(book.quantidade) || 0;

    info.append(
      heading,
      createElement('p', '', book.autor),
      createElement('strong', '', formatPrice(book.preco)),
      createElement('small', '', `${stockCount} em estoque`)
    );

    const cartForm = document.createElement('form');
    cartForm.method = 'post';
    cartForm.action = 'cart.php';

    cartForm.append(
      createHiddenInput('csrf', csrfToken),
      createHiddenInput('action', 'add'),
      createHiddenInput('livro_id', book.id)
    );

    const submitButton = createElement(
      'button',
      'button button-primary',
      stockCount > 0 ? 'Adicionar ao carrinho' : 'Sem estoque'
    );
    submitButton.type = 'submit';
    if (stockCount <= 0) {
      submitButton.disabled = true;
    }

    cartForm.append(submitButton);
    info.append(cartForm);
    card.append(imageLink, info);

    return card;
  }

  function renderBooks(books) {
    grid.replaceChildren();

    if (!Array.isArray(books) || books.length === 0) {
      grid.append(
        createElement('p', 'empty-state', 'Nenhum livro encontrado. Tente outra busca.')
      );
      return;
    }

    const fragment = document.createDocumentFragment();
    books.forEach((book) => {
      fragment.append(buildBookCard(book));
    });
    grid.append(fragment);
  }

  async function searchBooks() {
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    const params = new URLSearchParams({
      q: searchInput.value.trim(),
      categoria: categorySelect.value,
    });

    grid.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(`api/catalog.php?${params.toString()}`, {
        headers: { Accept: 'application/json' },
        signal: activeController.signal,
      });

      if (!response.ok) {
        throw new Error(`Erro na busca: ${response.status}`);
      }

      const data = await response.json();
      renderBooks(data);
    } catch (error) {
      if (error.name === 'AbortError') return;
      // Mantém o comportamento padrão do formulário GET caso a API falhe.
    } finally {
      if (!activeController?.signal.aborted) {
        grid.removeAttribute('aria-busy');
      }
    }
  }

  searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(searchBooks, 250);
  });

  categorySelect.addEventListener('change', searchBooks);

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(debounceTimer);
    searchBooks();
  });
})();
