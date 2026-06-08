/* global AIWA_ADMIN */
(function () {
  const { createElement: h, useEffect, useMemo, useState } = wp.element;
  const apiFetch = wp.apiFetch;

  apiFetch.use(apiFetch.createNonceMiddleware(AIWA_ADMIN.nonce));

  const emptyWorkflow = {
    name: '',
    trigger_key: 'manual',
    action_key: 'ai_generate_log',
    prompt: 'Analyze this event and create a concise business summary with recommended next action.',
    status: 'active',
    settings: { webhook_url: '' },
  };

  function request(path, options = {}) {
    return apiFetch({ path: '/aiwa/v1' + path, ...options });
  }

  function App() {
    const [tab, setTab] = useState('dashboard');
    const [loading, setLoading] = useState(true);
    const [notice, setNotice] = useState('');
    const [data, setData] = useState({ workflows: [], logs: [], settings: {}, triggers: {}, actions: {} });

    const refresh = () => {
      setLoading(true);
      request('/bootstrap')
        .then((res) => setData(res))
        .catch((err) => setNotice(err.message || 'Unable to load plugin data.'))
        .finally(() => setLoading(false));
    };

    useEffect(refresh, []);

    const stats = useMemo(() => {
      const active = data.workflows.filter((w) => w.status === 'active').length;
      return { total: data.workflows.length, active, logs: data.logs.length };
    }, [data]);

    if (loading) {
      return h('div', { className: 'aiwa-shell' }, h('div', { className: 'aiwa-card' }, 'Loading dashboard...'));
    }

    return h('div', { className: 'aiwa-shell' },
      h(Header, { tab, setTab }),
      notice && h('div', { className: 'aiwa-notice', onClick: () => setNotice('') }, notice),
      tab === 'dashboard' && h(Dashboard, { stats, data, setTab, refresh, setNotice }),
      tab === 'workflows' && h(Workflows, { data, refresh, setNotice }),
      tab === 'assistant' && h(Assistant, { setNotice }),
      tab === 'settings' && h(Settings, { settings: data.settings, refresh, setNotice }),
      tab === 'logs' && h(Logs, { logs: data.logs, refresh })
    );
  }

  function Header({ tab, setTab }) {
    const items = [
      ['dashboard', 'Dashboard'],
      ['workflows', 'Workflows'],
      ['assistant', 'AI Assistant'],
      ['settings', 'Settings'],
      ['logs', 'Logs'],
    ];

    return h('div', { className: 'aiwa-hero' },
      h('div', null,
        h('p', { className: 'aiwa-kicker' }, 'React + WordPress + AI Automation'),
        h('h1', null, 'AI Workflow Automation'),
        h('p', null, 'Built by Shahbaz Elahi as a portfolio-grade WordPress plugin with secure REST APIs, automation triggers, and AI-powered actions.')
      ),
      h('div', { className: 'aiwa-tabs' }, items.map(([key, label]) =>
        h('button', { key, className: tab === key ? 'active' : '', onClick: () => setTab(key) }, label)
      ))
    );
  }

  function Dashboard({ stats, data, setTab, refresh, setNotice }) {
    return h('div', { className: 'aiwa-grid' },
      h('div', { className: 'aiwa-card aiwa-span-2' },
        h('h2', null, 'Automation Command Center'),
        h('p', null, 'Create workflows that react to WordPress events, run AI prompts, save outputs, send webhooks, and log automation activity.'),
        h('div', { className: 'aiwa-stat-row' },
          h(Stat, { label: 'Total Workflows', value: stats.total }),
          h(Stat, { label: 'Active Workflows', value: stats.active }),
          h(Stat, { label: 'Recent Logs', value: stats.logs })
        ),
        h('div', { className: 'aiwa-actions' },
          h('button', { className: 'button button-primary', onClick: () => setTab('workflows') }, 'Create Workflow'),
          h('button', { className: 'button', onClick: refresh }, 'Refresh')
        )
      ),
      h('div', { className: 'aiwa-card' },
        h('h3', null, 'Quick Demo'),
        h('p', null, 'Run a sample lead-summary preview without an API key.'),
        h('button', {
          className: 'button',
          onClick: () => request('/ai/preview', {
            method: 'POST',
            data: { task: 'lead_summary', input: 'Client needs WooCommerce automation urgently.' },
          }).then((res) => setNotice(res.output)).catch((e) => setNotice(e.message))
        }, 'Run AI Preview')
      ),
      h('div', { className: 'aiwa-card aiwa-span-3' },
        h('h3', null, 'Latest Activity'),
        data.logs.length ? h(LogTable, { logs: data.logs.slice(0, 5) }) : h('p', null, 'No logs yet. Create and run a workflow to see activity here.')
      )
    );
  }

  function Stat({ label, value }) {
    return h('div', { className: 'aiwa-stat' }, h('strong', null, value), h('span', null, label));
  }

  function Workflows({ data, refresh, setNotice }) {
    const [form, setForm] = useState(emptyWorkflow);
    const [editingId, setEditingId] = useState(null);

    const update = (key, value) => setForm((prev) => ({ ...prev, [key]: value }));
    const updateSettings = (key, value) => setForm((prev) => ({ ...prev, settings: { ...prev.settings, [key]: value } }));

    const save = () => {
      if (!form.name.trim()) {
        setNotice('Workflow name is required.');
        return;
      }
      const path = editingId ? `/workflows/${editingId}` : '/workflows';
      const method = editingId ? 'PUT' : 'POST';
      request(path, { method, data: form })
        .then(() => {
          setNotice(editingId ? 'Workflow updated.' : 'Workflow created.');
          setForm(emptyWorkflow);
          setEditingId(null);
          refresh();
        })
        .catch((err) => setNotice(err.message));
    };

    const edit = (workflow) => {
      setEditingId(workflow.id);
      setForm({ ...emptyWorkflow, ...workflow, settings: { webhook_url: workflow.settings?.webhook_url || '' } });
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const remove = (workflow) => {
      if (!window.confirm('Delete this workflow?')) return;
      request(`/workflows/${workflow.id}`, { method: 'DELETE' })
        .then(() => { setNotice('Workflow deleted.'); refresh(); })
        .catch((err) => setNotice(err.message));
    };

    const run = (workflow) => {
      request(`/workflows/${workflow.id}/run`, {
        method: 'POST',
        data: { manual_input: 'Manual workflow test from React dashboard.', site: AIWA_ADMIN.siteName },
      }).then((res) => {
        setNotice(res.output || 'Workflow ran successfully.');
        refresh();
      }).catch((err) => setNotice(err.message));
    };

    return h('div', { className: 'aiwa-grid' },
      h('div', { className: 'aiwa-card aiwa-span-1' },
        h('h2', null, editingId ? 'Edit Workflow' : 'Create Workflow'),
        h(Field, { label: 'Workflow Name', value: form.name, onChange: (v) => update('name', v), placeholder: 'Lead Qualification Summary' }),
        h(SelectField, { label: 'Trigger', value: form.trigger_key, options: data.triggers, onChange: (v) => update('trigger_key', v) }),
        h(SelectField, { label: 'Action', value: form.action_key, options: data.actions, onChange: (v) => update('action_key', v) }),
        h(TextArea, { label: 'AI Prompt', value: form.prompt, onChange: (v) => update('prompt', v) }),
        h(Field, { label: 'Webhook URL optional', value: form.settings.webhook_url, onChange: (v) => updateSettings('webhook_url', v), placeholder: 'https://example.com/webhook' }),
        h(SelectField, { label: 'Status', value: form.status, options: { active: 'Active', paused: 'Paused' }, onChange: (v) => update('status', v) }),
        h('div', { className: 'aiwa-actions' },
          h('button', { className: 'button button-primary', onClick: save }, editingId ? 'Update Workflow' : 'Save Workflow'),
          editingId && h('button', { className: 'button', onClick: () => { setEditingId(null); setForm(emptyWorkflow); } }, 'Cancel')
        )
      ),
      h('div', { className: 'aiwa-card aiwa-span-2' },
        h('h2', null, 'Saved Workflows'),
        data.workflows.length ? data.workflows.map((workflow) =>
          h('div', { className: 'aiwa-workflow', key: workflow.id },
            h('div', null,
              h('strong', null, workflow.name),
              h('p', null, `${data.triggers[workflow.trigger_key] || workflow.trigger_key} → ${data.actions[workflow.action_key] || workflow.action_key}`),
              h('span', { className: `aiwa-badge ${workflow.status}` }, workflow.status)
            ),
            h('div', { className: 'aiwa-actions' },
              h('button', { className: 'button', onClick: () => run(workflow) }, 'Run'),
              h('button', { className: 'button', onClick: () => edit(workflow) }, 'Edit'),
              h('button', { className: 'button aiwa-danger', onClick: () => remove(workflow) }, 'Delete')
            )
          )
        ) : h('p', null, 'No workflows saved yet.')
      )
    );
  }

  function Assistant({ setNotice }) {
    const [task, setTask] = useState('lead_summary');
    const [input, setInput] = useState('A client submitted a form asking for a WooCommerce automation setup and wants to start this week.');
    const [output, setOutput] = useState('');
    const [live, setLive] = useState(false);
    const [busy, setBusy] = useState(false);

    const run = () => {
      setBusy(true);
      request('/ai/preview', {
        method: 'POST',
        data: { task, input, live, prompt: 'Create a practical business automation output for this input.' },
      }).then((res) => setOutput(res.output)).catch((e) => setNotice(e.message)).finally(() => setBusy(false));
    };

    return h('div', { className: 'aiwa-grid' },
      h('div', { className: 'aiwa-card' },
        h('h2', null, 'AI Assistant'),
        h(SelectField, { label: 'Task Type', value: task, options: { lead_summary: 'Lead Summary', seo_meta: 'SEO Meta', social_caption: 'Social Caption', general: 'General' }, onChange: setTask }),
        h(TextArea, { label: 'Input', value: input, onChange: setInput }),
        h('label', { className: 'aiwa-check' }, h('input', { type: 'checkbox', checked: live, onChange: (e) => setLive(e.target.checked) }), ' Use live API key'),
        h('button', { className: 'button button-primary', onClick: run, disabled: busy }, busy ? 'Generating...' : 'Generate')
      ),
      h('div', { className: 'aiwa-card aiwa-span-2' },
        h('h2', null, 'Output'),
        h('pre', { className: 'aiwa-output' }, output || 'Generated output will appear here.')
      )
    );
  }

  function Settings({ settings, refresh, setNotice }) {
    const [form, setForm] = useState({ ...settings, api_key: '' });
    const update = (key, value) => setForm((prev) => ({ ...prev, [key]: value }));

    const save = () => {
      request('/settings', { method: 'PUT', data: form })
        .then(() => { setNotice('Settings saved.'); refresh(); })
        .catch((e) => setNotice(e.message));
    };

    return h('div', { className: 'aiwa-card aiwa-settings' },
      h('h2', null, 'AI Provider Settings'),
      h('p', null, 'Use any OpenAI-compatible chat completions endpoint. API keys are stored in WordPress options.'),
      h(Field, { label: 'Provider', value: form.provider || '', onChange: (v) => update('provider', v) }),
      h(Field, { label: 'API Key', value: form.api_key || '', onChange: (v) => update('api_key', v), placeholder: settings.api_key ? 'Saved. Enter new key to replace.' : 'sk-...' }),
      h(Field, { label: 'Model', value: form.model || '', onChange: (v) => update('model', v), placeholder: 'gpt-4o-mini' }),
      h(Field, { label: 'Endpoint', value: form.endpoint || '', onChange: (v) => update('endpoint', v) }),
      h('label', { className: 'aiwa-check' }, h('input', { type: 'checkbox', checked: !!Number(form.enable_logs), onChange: (e) => update('enable_logs', e.target.checked ? 1 : 0) }), ' Enable activity logs'),
      h('button', { className: 'button button-primary', onClick: save }, 'Save Settings')
    );
  }

  function Logs({ logs, refresh }) {
    return h('div', { className: 'aiwa-card' },
      h('div', { className: 'aiwa-between' }, h('h2', null, 'Activity Logs'), h('button', { className: 'button', onClick: refresh }, 'Refresh')),
      logs.length ? h(LogTable, { logs }) : h('p', null, 'No logs found.')
    );
  }

  function LogTable({ logs }) {
    return h('table', { className: 'widefat striped aiwa-table' },
      h('thead', null, h('tr', null, h('th', null, 'Date'), h('th', null, 'Type'), h('th', null, 'Message'), h('th', null, 'Workflow'))),
      h('tbody', null, logs.map((log) => h('tr', { key: log.id },
        h('td', null, log.created_at),
        h('td', null, log.event_type),
        h('td', null, log.message),
        h('td', null, log.workflow_id || '-')
      )))
    );
  }

  function Field({ label, value, onChange, placeholder = '' }) {
    return h('label', { className: 'aiwa-field' }, h('span', null, label), h('input', { type: 'text', value, placeholder, onChange: (e) => onChange(e.target.value) }));
  }

  function TextArea({ label, value, onChange }) {
    return h('label', { className: 'aiwa-field' }, h('span', null, label), h('textarea', { value, rows: 6, onChange: (e) => onChange(e.target.value) }));
  }

  function SelectField({ label, value, options, onChange }) {
    return h('label', { className: 'aiwa-field' }, h('span', null, label), h('select', { value, onChange: (e) => onChange(e.target.value) }, Object.keys(options).map((key) => h('option', { value: key, key }, options[key]))));
  }

  wp.element.render(h(App), document.getElementById('aiwa-root'));
})();
