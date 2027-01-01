(() => {
  const page = window.location.pathname.split("/").pop().replace(/\.html$/i, "");
  const resourceByPage = {
    index: "home",
    berita: "berita",
    "berita-detail": "berita_detail",
    agenda: "agenda",
    galeri: "galeri",
    program: "program",
    struktur: "struktur",
    kontak: "kontak",
    profil: "kontak",
    sejarah: "kontak",
  };
  const resource = resourceByPage[page];
  if (!resource) return;

  const make = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  };

  const mediaUrl = (value) => {
    if (typeof value !== "string") return "";
    if (/^\.\.\/admin\/uploads\/[a-f0-9]{48}\.(jpg|png|webp)$/.test(value)) {
      return value;
    }
    try {
      const url = new URL(value);
      return url.protocol === "https:" ? url.href : "";
    } catch {
      return "";
    }
  };

  const dateText = (value) => {
    if (!value) return "";
    const parsed = new Date(String(value).replace(" ", "T"));
    return Number.isNaN(parsed.getTime())
      ? String(value)
      : new Intl.DateTimeFormat("id-ID", {
          dateStyle: "long",
          timeStyle: String(value).includes(":") ? "short" : undefined,
        }).format(parsed);
  };

  const makeEmpty = (title, description) => {
    const empty = make("div", "empty-state empty-state-large");
    empty.append(make("h2", "", title), make("p", "", description));
    return empty;
  };

  const renderArticleCards = (items) =>
    items.map((item) => {
      const card = make("article", "info-card");
      if (item.kategori) card.append(make("span", "eyebrow", item.kategori));
      const title = make("h3");
      const link = make("a", "text-link", item.judul);
      link.href = `berita-detail.html?slug=${encodeURIComponent(item.slug)}`;
      title.append(link);
      card.append(title);
      if (item.published_at) card.append(make("small", "", dateText(item.published_at)));
      card.append(make("p", "", item.ringkasan || "Baca informasi selengkapnya."));
      return card;
    });

  const renderAgendaCards = (items) =>
    items.map((item) => {
      const card = make("article", "info-card");
      card.append(make("span", "eyebrow", item.status === "selesai" ? "Selesai" : "Agenda"));
      card.append(make("h3", "", item.judul));
      card.append(make("p", "", item.deskripsi || "Informasi kegiatan PAC IPNU-IPPNU Kademangan."));
      card.append(make("p", "section-lead", [dateText(item.mulai_pada), item.lokasi].filter(Boolean).join(" · ")));
      return card;
    });

  const renderProgramCards = (items) =>
    items.map((item) => {
      const card = make("article", "program-field");
      card.append(make("span", "card-number", item.status || "Program"));
      card.append(make("h3", "", item.nama_program));
      if (item.bidang) card.append(make("p", "eyebrow", item.bidang));
      card.append(make("p", "", item.deskripsi || "Informasi program kerja."));
      if (item.tanggal_mulai) {
        card.append(make("small", "", [dateText(item.tanggal_mulai), dateText(item.tanggal_selesai)].filter(Boolean).join(" – ")));
      }
      return card;
    });

  const renderGallery = (grid, items) => {
    if (!(grid instanceof HTMLElement) || !items.length) return;
    grid.replaceChildren();
    items.forEach((item) => {
      const source = mediaUrl(item.file_media);
      if (!source) return;
      if (item.jenis_media === "video") {
        const link = make("a", "gallery-item");
        link.href = source;
        link.target = "_blank";
        link.rel = "noopener noreferrer";
        link.append(make("span", "gallery-caption", `${item.kategori || "Video"} · ${item.judul}`));
        grid.append(link);
        return;
      }
      const button = make("button", "gallery-item");
      button.type = "button";
      button.setAttribute("aria-label", `Perbesar foto ${item.judul}`);
      button.dataset.lightboxSrc = source;
      button.dataset.lightboxCaption = item.keterangan || item.judul;
      const image = make("img");
      image.src = source;
      image.alt = item.judul;
      image.loading = "lazy";
      const caption = make("span", "gallery-caption");
      caption.append(make("span", "gallery-category", item.kategori || "Kegiatan"));
      caption.append(make("strong", "", item.judul));
      if (item.keterangan) caption.append(make("small", "", item.keterangan));
      button.append(image, caption);
      button.addEventListener("click", () => {
        const dialog = document.querySelector(".lightbox");
        const lightboxImage = dialog?.querySelector(".lightbox-image");
        const lightboxCaption = dialog?.querySelector(".lightbox-caption");
        if (!(dialog instanceof HTMLDialogElement) || !(lightboxImage instanceof HTMLImageElement) || !(lightboxCaption instanceof HTMLElement)) return;
        lightboxImage.src = source;
        lightboxImage.alt = item.judul || "";
        lightboxCaption.textContent = item.keterangan || item.judul || "";
        dialog.showModal();
      });
      grid.append(button);
    });
  };

  const renderStructure = (items) => {
    document.querySelectorAll(".content-section").forEach((section) => {
      const heading = section.querySelector(".section-heading h2");
      const org = heading?.textContent?.includes("Putri") ? "IPPNU" : "IPNU";
      const members = items.filter((item) => item.organisasi === org);
      if (!members.length) return;
      const chart = section.querySelector(".org-chart");
      if (!(chart instanceof HTMLElement)) return;
      chart.replaceChildren();
      const lead = make("div", "org-level org-level-lead");
      const others = make("div", "org-level org-level-two");
      members.forEach((member) => {
        const card = make("article", "person-card");
        const photo = mediaUrl(member.foto);
        if (photo) {
          const image = make("img", `person-avatar${member.jabatan.toLowerCase().includes("ketua") ? " person-avatar--lead" : ""}`);
          image.src = photo;
          image.alt = `Foto ${member.nama}`;
          image.loading = "lazy";
          card.append(image);
        } else {
          card.append(make("span", `person-avatar${org === "IPPNU" ? " person-avatar-ippnu" : ""}`, "FOTO"));
        }
        const details = make("div");
        details.append(make("span", "person-role", member.jabatan));
        details.append(make("h3", "", member.nama));
        if (member.bidang) details.append(make("p", "", member.bidang));
        if (member.periode_mulai || member.periode_selesai) {
          details.append(make("p", "", `${member.periode_mulai || ""}${member.periode_selesai ? `–${member.periode_selesai}` : ""}`));
        }
        card.append(details);
        (member.jabatan.toLowerCase().includes("ketua") ? lead : others).append(card);
      });
      chart.append(lead, others);
    });
  };

  const applySettings = (settings) => {
    if (!settings || typeof settings !== "object") return;
    const orgName = settings.nama_organisasi;
    if (typeof orgName === "string" && orgName.trim()) {
      document.querySelectorAll(".site-brand__text, .footer-brand").forEach((node) => {
        node.textContent = orgName;
      });
    }
    const logo = mediaUrl(settings.logo);
    if (logo) {
      document.querySelectorAll(".site-brand__mark, .site-loader__logo").forEach((node) => {
        if (node instanceof HTMLImageElement) node.src = logo;
      });
    }
    if (page === "kontak") {
      const paragraphs = document.querySelectorAll(".contact-card p");
      if (paragraphs[0] && settings.alamat) paragraphs[0].textContent = settings.alamat;
      if (paragraphs[1] && settings.whatsapp) paragraphs[1].textContent = settings.whatsapp;
      if (paragraphs[2]) {
        paragraphs[2].textContent = [settings.email, settings.instagram, settings.facebook].filter(Boolean).join(" · ") || paragraphs[2].textContent;
      }
      const formNote = document.querySelector(".contact-form .form-note");
      if (formNote) formNote.textContent = "Pesan akan dikirim kepada administrator PAC IPNU-IPPNU Kademangan.";
    }
    if (typeof settings.footer === "string" && settings.footer.trim()) {
      const about = document.querySelector(".footer-about p");
      if (about) about.textContent = settings.footer;
    }
  };

  const renderHome = (data) => {
    const programs = document.querySelector('[aria-labelledby="program-title"] .compact-empty');
    if (programs && data.program.length) {
      const grid = make("div", "program-fields");
      grid.append(...renderProgramCards(data.program));
      programs.replaceWith(grid);
    }
    const newsAndAgenda = document.querySelector(".updates-grid");
    if (newsAndAgenda) {
      const cards = [...renderArticleCards(data.berita), ...renderAgendaCards(data.agenda)];
      if (cards.length) newsAndAgenda.replaceChildren(...cards.slice(0, 6));
    }
    const preview = document.querySelector(".home-gallery-preview .gallery-preview");
    const item = data.galeri[0];
    if (preview && item) {
      const source = mediaUrl(item.file_media);
      if (source && item.jenis_media !== "video") {
        const image = preview.querySelector("img");
        if (image instanceof HTMLImageElement) {
          image.src = source;
          image.alt = item.judul || "Dokumentasi kegiatan";
        }
        const caption = preview.querySelector("span");
        if (caption) caption.textContent = [item.kategori, item.judul].filter(Boolean).join(" · ");
        preview.setAttribute("aria-label", `Lihat galeri kegiatan ${item.judul || ""}`);
      }
    }
  };

  const renderContactForm = (csrfToken) => {
    const form = document.querySelector("[data-contact-form]");
    if (!(form instanceof HTMLFormElement)) return;
    const status = form.querySelector("[data-form-status]");
    if (!(status instanceof HTMLElement)) return;
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      event.stopImmediatePropagation();
      const button = form.querySelector('button[type="submit"]');
      if (button instanceof HTMLButtonElement) button.disabled = true;
      status.textContent = "Mengirim pesan…";
      try {
        const response = await fetch("api.php?resource=message", {
          method: "POST",
          credentials: "same-origin",
          headers: { "X-CSRF-Token": csrfToken },
          body: new FormData(form),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || "Pesan tidak dapat dikirim.");
        status.textContent = result.message;
        form.reset();
      } catch (error) {
        status.textContent = error instanceof Error ? error.message : "Pesan tidak dapat dikirim.";
      } finally {
        if (button instanceof HTMLButtonElement) button.disabled = false;
      }
    }, true);
  };

  const render = (data) => {
    applySettings(data.settings);
    if (page === "berita" && data.items.length) {
      const area = document.querySelector(".content-section .empty-state");
      if (area) {
        const grid = make("div", "info-grid");
        grid.append(...renderArticleCards(data.items));
        area.replaceWith(grid);
      }
    } else if (page === "agenda" && data.items.length) {
      const area = document.querySelector(".content-section .empty-state");
      if (area) {
        const grid = make("div", "info-grid");
        grid.append(...renderAgendaCards(data.items));
        area.replaceWith(grid);
      }
    } else if (page === "program" && data.items.length) {
      const area = document.querySelector(".content-section .empty-state");
      if (area) {
        const grid = make("div", "program-fields");
        grid.append(...renderProgramCards(data.items));
        area.replaceWith(grid);
      }
    } else if (page === "galeri") {
      renderGallery(document.querySelector(".gallery-grid"), data.items);
    } else if (page === "struktur") {
      renderStructure(data.items);
    } else if (page === "berita-detail" && data.item) {
      const article = document.querySelector(".article-placeholder");
      if (article) {
        const elements = [make("p", "eyebrow", data.item.kategori || "Detail berita"), make("h1", "", data.item.judul)];
        if (data.item.published_at) elements.push(make("p", "section-lead", dateText(data.item.published_at)));
        const imageUrl = mediaUrl(data.item.gambar);
        if (imageUrl) {
          const image = make("img");
          image.src = imageUrl;
          image.alt = data.item.judul;
          elements.push(image);
        }
        if (data.item.ringkasan) elements.push(make("p", "", data.item.ringkasan));
        String(data.item.konten || "").split(/\r?\n/).filter(Boolean).forEach((paragraph) => elements.push(make("p", "", paragraph)));
        const back = make("a", "tombol-utama", "Kembali ke berita");
        back.href = "berita.html";
        elements.push(back);
        article.replaceChildren(...elements);
      }
    } else if (page === "kontak") {
      renderContactForm(data.csrf_token);
    } else if (page === "index") {
      renderHome(data);
    }
  };

  const query = new URLSearchParams({ resource, page });
  if (page === "berita-detail") {
    const slug = new URLSearchParams(window.location.search).get("slug");
    if (slug) query.set("slug", slug);
  }
  fetch(`api.php?${query.toString()}`, { credentials: "same-origin", headers: { Accept: "application/json" } })
    .then(async (response) => {
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || "Konten belum dapat dimuat.");
      return payload;
    })
    .then(render)
    .catch((error) => {
      console.error("Konten website PAC gagal dimuat:", error);
      if (page === "kontak") {
        const status = document.querySelector("[data-form-status]");
        if (status) status.textContent = "Formulir belum terhubung. Periksa konfigurasi server sebelum mengirim pesan.";
      }
      const main = document.querySelector("main");
      if (main) {
        const notice = make("p", "note-text", "Data terbaru belum dapat dimuat dari server. Konten yang sudah ditampilkan tetap tersedia.");
        notice.setAttribute("role", "status");
        main.append(notice);
      }
    });
})();
