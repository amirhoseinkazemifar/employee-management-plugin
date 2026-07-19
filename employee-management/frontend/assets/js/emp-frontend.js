(() => {
  const ajax = window.emp_ajax || {};
  const post = (action, data = {}, files = null) => {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('nonce', ajax.nonce || '');
    Object.entries(data).forEach(([key, value]) => {
      if (value !== undefined && value !== null) {
        formData.append(key, value);
      }
    });
    if (files) {
      Object.entries(files).forEach(([key, value]) => formData.append(key, value));
    }
    return fetch(ajax.ajaxurl, {
      method: 'POST',
      credentials: 'same-origin',
      body: formData,
    }).then((response) => response.json());
  };

  const toast = (message) => {
    if (!message) return;
    window.alert(message);
  };

  const updateTaskLocks = (card) => {
    const checks = [...card.querySelectorAll('.task input')];
    checks.forEach((input, index) => {
      const previousDone = index === 0 || checks[index - 1].checked;
      if (!input.checked) {
        input.disabled = !previousDone;
      } else {
        input.disabled = false;
      }
      input.closest('.task')?.classList.toggle('done', input.checked);
    });
    const allDone = checks.length > 0 && checks.every((item) => item.checked);
    const deliver = card.querySelector('.emp-deliver-project');
    if (deliver) {
      deliver.disabled = !allDone;
      deliver.classList.toggle('enabled', allDone);
    }
  };

  document.querySelectorAll('.emp-project-tabs').forEach((tabs) => {
    tabs.addEventListener('click', (event) => {
      const button = event.target.closest('button[data-filter]');
      if (!button) return;
      tabs.querySelectorAll('button').forEach((item) => item.classList.remove('active'));
      button.classList.add('active');
      const filter = button.dataset.filter;
      document.querySelectorAll('.emp-project-card').forEach((card) => {
        card.style.display = filter === 'all' || card.dataset.status === filter ? '' : 'none';
      });
    });
  });

  document.querySelectorAll('.emp-project-card').forEach((card) => updateTaskLocks(card));

  document.addEventListener('change', (event) => {
    const input = event.target.closest('.emp-project-card .task input');
    if (!input) return;
    const card = input.closest('.emp-project-card');
    const previous = !input.checked;
    post('emp_mark_task', {
      project_id: card.dataset.projectId,
      task_id: input.dataset.taskId,
      is_done: input.checked ? '1' : '0',
    }).then((response) => {
      if (!response.success) {
        input.checked = previous;
        toast(response.data?.message || 'ذخیره تغییرات انجام نشد.');
      } else {
        card.querySelector('.emp-progress-text').textContent = `${response.data.progress}%`;
        card.querySelector('.emp-progress-fill').style.width = `${response.data.progress}%`;
      }
      updateTaskLocks(card);
    }).catch(() => {
      input.checked = previous;
      updateTaskLocks(card);
      toast('خطا در ارتباط با سرور.');
    });
  });

  const requestButton = document.querySelector('.emp-request-project');
  if (requestButton) {
    requestButton.addEventListener('click', () => {
      if (requestButton.disabled) return;
      requestButton.disabled = true;
      post('emp_request_project').then((response) => {
        toast(response.data?.message || 'درخواست ثبت شد.');
        if (!response.success) {
          requestButton.disabled = false;
        }
      }).catch(() => {
        requestButton.disabled = false;
        toast('امکان ثبت درخواست وجود ندارد.');
      });
    });
  }

  const bankForm = document.querySelector('.emp-bank-card-form');
  const displayBox = document.querySelector('.emp-bank-card-display');
  const editToggle = document.querySelector('.emp-card-edit-toggle');
  if (editToggle && bankForm && displayBox) {
    editToggle.addEventListener('click', () => {
      displayBox.style.display = 'none';
      bankForm.style.display = 'flex';
    });
  }
  if (bankForm) {
    bankForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const cardInput = bankForm.querySelector('input[name="card_number"]');
      post('emp_save_bank_card', { card_number: cardInput.value }).then((response) => {
        if (!response.success) {
          toast(response.data?.message || 'ذخیره شماره کارت انجام نشد.');
          return;
        }
        toast(response.data.message);
        const wrapper = bankForm.closest('.emp-bank-card-box');
        let display = wrapper.querySelector('.emp-bank-card-display');
        if (!display) {
          display = document.createElement('div');
          display.className = 'card-display emp-bank-card-display';
          display.innerHTML = '<div class="card-mask"></div><button type="button" class="emp-card-edit-toggle">ويرايش</button>';
          bankForm.parentNode.insertBefore(display, bankForm);
          display.querySelector('.emp-card-edit-toggle').addEventListener('click', () => {
            display.style.display = 'none';
            bankForm.style.display = 'flex';
          });
        }
        display.querySelector('.card-mask').textContent = response.data.masked_card;
        display.style.display = 'flex';
        bankForm.style.display = 'none';
      });
    });
  }

  document.querySelectorAll('.emp-deliver-project').forEach((button) => {
    button.addEventListener('click', () => {
      if (button.disabled) return;
      const card = button.closest('.emp-project-card');
      post('emp_deliver_project', { project_id: card.dataset.projectId }).then((response) => {
        toast(response.data?.message || 'درخواست تحویل ثبت شد.');
      }).catch(() => toast('امکان ثبت درخواست تحویل وجود ندارد.'));
    });
  });

  const chatRoot = document.querySelector('.emp-chat-view');
  if (chatRoot) {
    const body = chatRoot.querySelector('.emp-chat-body');
    const form = chatRoot.querySelector('.emp-chat-form');
    const input = chatRoot.querySelector('.emp-chat-message');
    const fileInput = chatRoot.querySelector('.emp-chat-file');
    const attachButton = chatRoot.querySelector('.emp-chat-attach');
    const preview = chatRoot.querySelector('.emp-chat-attachment-preview');
    let pendingAttachment = null;

    const scrollToBottom = () => {
      if (body) body.scrollTop = body.scrollHeight;
    };
    scrollToBottom();

    attachButton?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', () => {
      const file = fileInput.files?.[0];
      if (!file) return;
      post('emp_upload_attachment', { project_id: chatRoot.dataset.projectId }, { file }).then((response) => {
        if (!response.success) {
          toast(response.data?.message || 'بارگذاری فایل انجام نشد.');
          return;
        }
        pendingAttachment = response.data;
        preview.innerHTML = `<a class="file-box" href="${response.data.url}" target="_blank" rel="noopener"><span>📄</span><span>${response.data.name}</span></a>`;
      }).catch(() => toast('خطا در بارگذاری فایل.'));
    });

    const appendMessages = (html) => {
      if (!html || !body) return;
      const empty = body.querySelector('.emp-chat-empty');
      if (empty) empty.remove();
      body.insertAdjacentHTML('beforeend', html);
      scrollToBottom();
    };

    form?.addEventListener('submit', (event) => {
      event.preventDefault();
      if (chatRoot.dataset.disabled === '1') return;
      const message = input.value.trim();
      if (!message && !pendingAttachment) return;
      post('emp_send_message', {
        project_id: chatRoot.dataset.projectId,
        message,
        attachment_id: pendingAttachment?.attachment_id || 0,
      }).then((response) => {
        if (!response.success) {
          toast(response.data?.message || 'ارسال پیام انجام نشد.');
          return;
        }
        appendMessages(response.data.message_html);
        chatRoot.dataset.lastId = response.data.last_id;
        input.value = '';
        fileInput.value = '';
        pendingAttachment = null;
        preview.innerHTML = '';
      }).catch(() => toast('ارسال پیام انجام نشد.'));
    });

    const pollMessages = () => {
      if (!chatRoot.dataset.projectId) return;
      post('emp_load_messages', {
        project_id: chatRoot.dataset.projectId,
        last_id: chatRoot.dataset.lastId || 0,
      }).then((response) => {
        if (!response.success) return;
        if (response.data.html) appendMessages(response.data.html);
        chatRoot.dataset.lastId = response.data.last_id || chatRoot.dataset.lastId;
      });
    };

    setInterval(pollMessages, ajax.pollInterval || 5000);
  }

  const notificationBell = document.querySelector('.emp-notification-bell');
  if (notificationBell) {
    const badge = notificationBell.querySelector('.notify-count');
    notificationBell.addEventListener('click', () => {
      post('emp_mark_notifications_read').then(() => {
        if (badge) badge.style.display = 'none';
      });
    });
    setInterval(() => {
      post('emp_get_notifications').then((response) => {
        if (!response.success || !badge) return;
        const count = Number(response.data.count || 0);
        badge.textContent = count;
        badge.style.display = count ? 'flex' : 'none';
      });
    }, ajax.notifyInterval || 30000);
  }

  document.querySelectorAll('.emp-otp-send-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const identifier = form.querySelector('[name="identifier"]').value;
      const messageBox = form.querySelector('.emp-otp-message');
      post('emp_send_otp', { identifier }).then((response) => {
        messageBox.textContent = response.data?.message || '';
      }).catch(() => {
        messageBox.textContent = 'ارسال کد انجام نشد.';
      });
    });
  });

  document.querySelectorAll('.emp-otp-verify-form').forEach((form) => {
    const resend = form.querySelector('.emp-otp-resend');
    const messageBox = form.querySelector('.emp-otp-message');
    let seconds = Number(resend?.dataset.seconds || 60);
    const tick = () => {
      if (!resend) return;
      if (seconds <= 0) {
        resend.disabled = false;
        resend.textContent = 'ارسال مجدد';
        return;
      }
      resend.disabled = true;
      resend.textContent = `ارسال مجدد (${seconds})`;
      seconds -= 1;
      setTimeout(tick, 1000);
    };
    if (resend) tick();
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      post('emp_verify_otp', {
        identifier: form.querySelector('[name="identifier"]').value,
        token: form.querySelector('[name="token"]').value,
      }).then((response) => {
        messageBox.textContent = response.data?.message || '';
        if (response.success && response.data?.redirect) {
          window.location.href = response.data.redirect;
        }
      }).catch(() => {
        messageBox.textContent = 'بررسی کد انجام نشد.';
      });
    });
    resend?.addEventListener('click', () => {
      seconds = 60;
      tick();
      post('emp_send_otp', { identifier: form.querySelector('[name="identifier"]').value }).then((response) => {
        messageBox.textContent = response.data?.message || '';
      });
    });
  });

  document.querySelectorAll('.emp-mobile-nav-toggle').forEach((toggle) => {
    toggle.addEventListener('click', () => {
      document.body.classList.toggle('emp-mobile-nav-open');
    });
  });
})();
