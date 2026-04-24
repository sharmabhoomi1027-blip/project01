const App = (() => {
  let progressChart = null;

  const api = async (url, method = "GET", payload = null) => {
    const options = { method, credentials: "include" };
    if (payload) {
      options.headers = { "Content-Type": "application/json" };
      options.body = JSON.stringify(payload);
    }

    const response = await fetch(url, options);
    const data = await response.json();
    if (!response.ok || !data.ok) {
      throw new Error(data.error || "Request failed");
    }
    return data;
  };

  const session = async () => api("../api/auth.php?action=session");

  const applyDarkMode = (enabled) => {
    document.body.classList.toggle("dark", Boolean(enabled));
  };

  const guardGuest = async () => {
    try {
      const data = await session();
      if (data.authenticated) {
        window.location.href = "./dashboard.php";
      }
    } catch (_) {}
  };

  const requireUser = async () => {
    const data = await session();
    if (!data.authenticated) {
      window.location.href = "./index.php";
      return null;
    }
    applyDarkMode(Number(data.user.dark_mode) === 1);
    return data.user;
  };

  const bindLogin = () => {
    const form = document.getElementById("login-form");
    if (!form) return;
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const msg = document.getElementById("auth-message");
      const payload = Object.fromEntries(new FormData(form));
      try {
        await api("../api/auth.php?action=login", "POST", payload);
        window.location.href = "./dashboard.php";
      } catch (err) {
        msg.textContent = err.message;
      }
    });
  };

  const bindSignup = () => {
    const form = document.getElementById("signup-form");
    if (!form) return;
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const msg = document.getElementById("auth-message");
      const payload = Object.fromEntries(new FormData(form));
      try {
        await api("../api/auth.php?action=signup", "POST", payload);
        window.location.href = "./dashboard.php";
      } catch (err) {
        msg.textContent = err.message;
      }
    });
  };

  const bindLogout = () => {
    const btn = document.getElementById("logout-btn");
    if (!btn) return;
    btn.addEventListener("click", async () => {
      await api("../api/auth.php?action=logout");
      window.location.href = "./index.php";
    });
  };

  const renderStats = (stats) => {
    const host = document.getElementById("stats-cards");
    if (!host) return;
    host.innerHTML = "";
    const cards = [
      ["Total", stats.total_tasks],
      ["Done", stats.done_tasks],
      ["In Progress", stats.in_progress_tasks],
      ["To Do", stats.todo_tasks],
      ["Streak (days)", stats.streak],
    ];
    cards.forEach(([label, value]) => {
      const el = document.createElement("div");
      el.className = "stat-tile";
      el.innerHTML = `<small>${label}</small><strong>${value}</strong>`;
      host.appendChild(el);
    });
  };

  const renderChart = (chartData) => {
    const canvas = document.getElementById("progressChart");
    if (!canvas || typeof Chart === "undefined") return;
    if (progressChart) progressChart.destroy();
    progressChart = new Chart(canvas, {
      type: "line",
      data: {
        labels: chartData.labels,
        datasets: [
          {
            label: "Tasks created",
            data: chartData.values,
            borderColor: "#0f766e",
            backgroundColor: "rgba(15, 118, 110, 0.15)",
            fill: true,
            tension: 0.32,
          },
        ],
      },
      options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
      },
    });
  };

  const renderTasks = (tasks) => {
    const list = document.getElementById("task-list");
    if (!list) return;
    list.innerHTML = "";

    tasks.forEach((task) => {
      const li = document.createElement("li");
      li.className = "task-item";
      li.innerHTML = `
        <strong>${task.title}</strong>
        <div class="task-meta">Status: ${task.status} | Category: ${task.category_name || "None"} | Due: ${task.due_date || "N/A"}</div>
        <div class="task-actions">
          <button data-id="${task.id}" data-status="todo" class="ghost">To Do</button>
          <button data-id="${task.id}" data-status="in_progress" class="ghost">In Progress</button>
          <button data-id="${task.id}" data-status="done" class="ghost">Done</button>
          <button data-id="${task.id}" data-status="delete" class="ghost danger">Delete</button>
        </div>
      `;
      list.appendChild(li);
    });

    list.querySelectorAll("button[data-id]").forEach((btn) => {
      btn.addEventListener("click", async () => {
        const taskId = Number(btn.dataset.id);
        const status = btn.dataset.status;
        if (status === "delete") {
          await api("../api/tasks.php?action=delete", "POST", { task_id: taskId });
        } else {
          await api("../api/tasks.php?action=update_status", "POST", { task_id: taskId, status });
        }
        await refreshDashboard();
      });
    });
  };

  const loadTasks = async () => {
    const date = document.getElementById("filter-date")?.value;
    const url = date ? `../api/tasks.php?action=list&date=${encodeURIComponent(date)}` : "../api/tasks.php?action=list";
    const data = await api(url);
    renderTasks(data.tasks);
  };

  const renderCategories = (categories) => {
    const select = document.getElementById("category-select");
    if (!select) return;
    select.innerHTML = `<option value="">No Category</option>`;
    categories.forEach((cat) => {
      const opt = document.createElement("option");
      opt.value = cat.id;
      opt.textContent = cat.name;
      select.appendChild(opt);
    });
  };

  const loadCategories = async () => {
    const data = await api("../api/tasks.php?action=categories");
    renderCategories(data.categories);
  };

  const loadNotifications = async () => {
    await api("../api/notifications.php?action=check_reminders");
    const data = await api("../api/notifications.php?action=list");
    const list = document.getElementById("notification-list");
    const badge = document.getElementById("notif-badge");
    if (!list || !badge) return;

    list.innerHTML = "";
    let unread = 0;
    data.notifications.forEach((n) => {
      const li = document.createElement("li");
      li.className = "notification-item";
      li.textContent = `${n.message} (${n.created_at})`;
      list.appendChild(li);
      if (Number(n.is_read) === 0) unread += 1;
    });
    badge.textContent = String(unread);
  };

  const bindTaskForms = () => {
    const taskForm = document.getElementById("task-form");
    const catForm = document.getElementById("category-form");
    if (taskForm) {
      taskForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(taskForm));
        await api("../api/tasks.php?action=create", "POST", payload);
        taskForm.reset();
        await refreshDashboard();
      });
    }

    if (catForm) {
      catForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(catForm));
        await api("../api/tasks.php?action=add_category", "POST", payload);
        catForm.reset();
        await loadCategories();
      });
    }
  };

  const bindDateFilter = () => {
    const input = document.getElementById("filter-date");
    const clearBtn = document.getElementById("clear-date-filter");
    input?.addEventListener("change", loadTasks);
    clearBtn?.addEventListener("click", async () => {
      input.value = "";
      await loadTasks();
    });
  };

  const bindNotifications = () => {
    const markBtn = document.getElementById("mark-read-btn");
    markBtn?.addEventListener("click", async () => {
      await api("../api/notifications.php?action=mark_read", "POST", {});
      await loadNotifications();
    });
  };

  const renderChat = (messages) => {
    const chatBox = document.getElementById("chat-box");
    if (!chatBox) return;
    chatBox.innerHTML = "";
    messages.forEach((m) => {
      const el = document.createElement("div");
      el.className = `chat-msg ${m.sender}`;
      el.textContent = m.message;
      chatBox.appendChild(el);
    });
    chatBox.scrollTop = chatBox.scrollHeight;
  };

  const bindChat = () => {
    const form = document.getElementById("chat-form");
    if (!form) return;
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(form));
      const data = await api("../api/chat.php", "POST", payload);
      renderChat(data.messages);
      form.reset();
    });
  };

  const bindThemeToggle = (user) => {
    const btn = document.getElementById("dark-mode-toggle");
    if (!btn) return;
    btn.addEventListener("click", async () => {
      const enabled = !document.body.classList.contains("dark");
      applyDarkMode(enabled);
      await api("../api/profile.php?action=update", "POST", {
        name: user.name,
        avatar_style: user.avatar_style,
        avatar_color: user.avatar_color,
        dark_mode: enabled ? 1 : 0,
      });
    });
  };

  const refreshDashboard = async () => {
    const dashboard = await api("../api/dashboard.php");
    renderStats(dashboard.stats);
    renderChart(dashboard.chart);
    await loadTasks();
    await loadNotifications();
  };

  const initDashboard = async () => {
    const user = await requireUser();
    if (!user) return;

    bindLogout();
    bindTaskForms();
    bindDateFilter();
    bindNotifications();
    bindChat();
    bindThemeToggle(user);
    await loadCategories();
    await refreshDashboard();

    setInterval(async () => {
      try {
        await api("../api/realtime.php");
        await loadNotifications();
      } catch (_) {}
    }, 15000);
  };

  const updateAvatarPreview = () => {
    const preview = document.getElementById("avatar-preview");
    const name = document.querySelector('input[name="name"]')?.value || "User";
    const style = document.getElementById("avatar_style")?.value || "circle";
    const color = document.getElementById("avatar_color")?.value || "#0f766e";

    if (!preview) return;
    preview.className = "avatar-preview";
    if (style === "square") preview.classList.add("avatar-square");
    if (style === "diamond") preview.classList.add("avatar-diamond");
    preview.style.background = color;
    preview.innerHTML = style === "diamond" ? `<span>${name.charAt(0).toUpperCase()}</span>` : name.charAt(0).toUpperCase();
  };

  const initProfile = async () => {
    const user = await requireUser();
    if (!user) return;
    bindLogout();

    const form = document.getElementById("profile-form");
    if (!form) return;
    form.name.value = user.name || "";
    form.avatar_style.value = user.avatar_style || "circle";
    form.avatar_color.value = user.avatar_color || "#0f766e";
    form.dark_mode.checked = Number(user.dark_mode) === 1;
    applyDarkMode(form.dark_mode.checked);
    updateAvatarPreview();

    ["name", "avatar_style", "avatar_color"].forEach((field) => {
      form[field].addEventListener("input", updateAvatarPreview);
      form[field].addEventListener("change", updateAvatarPreview);
    });

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const msg = document.getElementById("profile-message");
      const payload = Object.fromEntries(new FormData(form));
      payload.dark_mode = form.dark_mode.checked ? 1 : 0;
      try {
        await api("../api/profile.php?action=update", "POST", payload);
        applyDarkMode(payload.dark_mode === 1);
        msg.style.color = "var(--primary)";
        msg.textContent = "Profile updated successfully.";
      } catch (err) {
        msg.style.color = "var(--danger)";
        msg.textContent = err.message;
      }
    });
  };

  return {
    guardGuest,
    bindLogin,
    bindSignup,
    initDashboard,
    initProfile,
  };
})();
