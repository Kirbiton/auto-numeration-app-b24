<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="ru">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Автонумерация в CRM</title>
  <script src="https://api.bitrix24.com/api/v1/"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="style.css">
</head>

<body>
  <div class="container">
    <header class="app-header">
      <div class="header-icon"><i data-lucide="hash"></i></div>
      <div>
        <h1>Автонумерация CRM</h1>
        <p>Автоматическое присвоение номеров элементам CRM</p>
      </div>
    </header>

    <section class="panel">
      <div class="section-heading">
        <div>
          <h2>Настройка нумерации</h2>
          <p>Выберите сущность и задайте параметры нумерации</p>
        </div>
        <span class="section-icon"><i data-lucide="settings-2"></i></span>
      </div>

      <div class="toolbar">
        <div class="form-group entity-group">
          <label for="entitySelect">CRM-сущность</label>
          <select id="entitySelect">
            <option value="">Загрузка сущностей…</option>
          </select>
        </div>
        <div class="form-group name-group">
          <label for="numerationFieldName">Название поля</label>
          <input type="text" id="numerationFieldName" class="inputText" placeholder="Например, Номер договора">
        </div>
        <button id="createButton" disabled>
          <i data-lucide="check"></i> Сохранить
        </button>
        <button id="deleteButton" class="danger-button" disabled title="Удалить поля">
          <i data-lucide="trash-2"></i>
        </button>
      </div>

      <button type="button" id="settingButton" class="settings-toggle">
        <i data-lucide="sliders-horizontal"></i>
        Дополнительные настройки
        <i data-lucide="chevron-down"></i>
      </button>

      <div class="settings collapsed" id="settingsSection">
        <div class="settings-content">
          <div class="form-group">
            <label for="textFull">Шаблон номера</label>
            <input type="text" id="textFull" class="inputText" placeholder="Например, ДОГ-{{НОМЕР}}/{{ДАТА~Y}}">
            <details class="template-reference">
              <summary>Справочник обозначений</summary>
              <div class="reference-content">
                <div class="reference-item">
                  <code>{{НОМЕР}}</code>
                  <span>Автоматически подставляет порядковый номер с учётом заданной минимальной длины</span>
                </div>
                <div class="reference-item">
                  <code>{{ПОЛЕ}}</code>
                  <span>Подставляет данные из выбранного поля. Поле должно быть одним из следующих типов:</span>
                  <span>Адрес, да/нет, дата, дата/время, деньги, список, ссылка, строка, число</span>
                  <code class="attention">ВАЖНО! Поле должно быть заполнено при создании элемента</code>
                </div>
                <div class="reference-item">
                  <strong>Формат поля</strong>
                  <span>Можно указать собственный формат: <code>{{ПОЛЕ~TITLE}}</code></span>
                </div>
                <div class="reference-example">
                  <span>Пример:</span>
                  <code>{{ПОЛЕ~TITLE}}/{{ПОЛЕ~UF_CRM_12_1234567}}</code>
                  <span>→</span>
                  <code>Сделка#1/Тестовый текст</code>
                </div>
                <div class="reference-item">
                  <code>{{ДАТА}}</code>
                  <span>Подставляет текущую дату в формате ДД.ММ.ГГГГ</span>
                </div>
                <div class="reference-item">
                  <strong>Формат даты</strong>
                  <span>Можно указать собственный формат: <code>{{ДАТА~d.m.Y}}</code></span>
                </div>
                <div class="reference-item">
                  <strong>Обозначения даты</strong>
                  <span><code>d</code> — день, <code>m</code> — месяц цифрами, <code>M</code> — месяц словом, <code>Y</code> — год</span>
                </div>
                <div class="reference-example">
                  <span>Пример:</span>
                  <code>{{ДАТА~Y-m-d}}</code>
                  <span>→</span>
                  <code id="dateExample"></code>
                </div>
              </div>
            </details>
            <details class="template-reference fields-reference">
              <summary>Справочник полей сущности</summary>
              <div class="reference-content">
                <input type="text" id="fieldSearch" placeholder="Поиск поля..." class="field-search">
                <div id="entityFieldsList" class="entity-fields-list"></div>
                <small>Нажмите на поле, чтобы скопировать его шаблон {{ПОЛЕ~ID}}</small>
              </div>
            </details>
          </div>

          <div class="preview-card">
            <span class="preview-label">Предпросмотр номера</span>
            <strong id="finalNumber">1</strong>
          </div>

          <div class="form-group">
            <label for="minNumber">Минимальная длина номера</label>
            <input type="number" id="minNumber" class="inputNumber" min="1" max="10" value="1">
            <span class="field-hint">Например, 4: номер 16 превратится в 0016</span>
          </div>

          <div class="settings-divider"></div>

          <label class="setting-option">
            <span>
              <strong>Сбрасывать нумерацию</strong>
              <small>Выберите период, по истечении которого нумерация будет начинаться заново</small>
            </span>
            <select id="newDateNumeration" class="reset-select" style="max-width: 300px;">
              <option value="none">Нет</option>
              <option value="day">Каждый день</option>
              <option value="month">Каждый месяц</option>
              <option value="year">Каждый год</option>
            </select>
          </label>

          <label class="setting-option">
            <span>
              <strong>Не перезаписывать существующий номер</strong>
              <small>Если поле уже заполнено, оставить его значение без изменений</small>
            </span>
            <span class="switch">
              <input type="checkbox" id="NoOverwriteNumber">
              <span class="slider"></span>
            </span>
          </label>

          <label class="setting-option">
            <span>
              <strong>Продолжать внутреннюю нумерацию</strong>
              <small>Учитывать элементы, которым номер не был присвоен автоматически</small>
            </span>
            <span class="switch">
              <input type="checkbox" id="continueInternalNumbering" disabled>
              <span class="slider disabled" id="spanCIN"></span>
            </span>
          </label>
        </div>
      </div>

      <div id="message" class="message muted"></div>
    </section>

    <section class="panel">
      <div class="section-heading">
        <div>
          <h2>CRM-сущности</h2>
          <p>Состояние настройки автоматической нумерации</p>
        </div>
        <span class="section-icon"><i data-lucide="database"></i></span>
      </div>

      <div class="entity-tabs">
        <button type="button" class="tab active" data-tab="configured">Настроенные</button>
        <button type="button" class="tab" data-tab="unconfigured">Не настроенные</button>
      </div>

      <div id="configured" class="muted">Проверка…</div>
      <div id="unconfigured" class="muted" hidden>Проверка…</div>

    </section>
  </div>

  <script>
    (function() {
      'use strict';
      lucide.createIcons();
      // Переменные
      const INT_FIELD_NAME = 'INTEGER_AUTO_NUMERATION';
      const STRING_FIELD_NAME = 'STRING_AUTO_NUMERATION';
      const CONFIG_FIELD_NAME = 'CONFIG_AUTO_NUMERATION';

      const FIELD_DEFINITIONS = [{
          name: INT_FIELD_NAME,
          type: 'integer',
          label: 'Авт. номер',
          sort: 100
        },
        {
          name: STRING_FIELD_NAME,
          type: 'string',
          label: 'Номер',
          sort: 110
        },
        {
          name: CONFIG_FIELD_NAME,
          type: 'string',
          label: 'Конфиг авто нумерации',
          sort: 120
        }
      ];
      const HANDLER_URL = 'https://bg59.online/Apps/test-b24-document-info/handler.php?key=b3faf5b59faee6b97dced60141d976d0984dab72496639c2';
      const NUMERIC_TYPES = ['integer', 'double'];
      const LOG_PREFIX = '[Integer auto numeration]';
      const STANDARD_ENTITIES = [{
          key: 'deal',
          title: 'Сделки',
          method: 'crm.deal.userfield.list',
          addMethod: 'crm.deal.userfield.add',
          event: 'ONCRMDEALADD'
        },
        {
          key: 'lead',
          title: 'Лиды',
          method: 'crm.lead.userfield.list',
          addMethod: 'crm.lead.userfield.add',
          event: 'ONCRMLEADADD'
        },
        {
          key: 'contact',
          title: 'Контакты',
          method: 'crm.contact.userfield.list',
          addMethod: 'crm.contact.userfield.add',
          event: 'ONCRMCONTACTADD'
        },
        {
          key: 'company',
          title: 'Компании',
          method: 'crm.company.userfield.list',
          addMethod: 'crm.company.userfield.add',
          event: 'ONCRMCOMPANYADD'
        }
      ];
      const SMART_EVENT = 'ONCRMDYNAMICITEMADD';
      let entities = [];
      let scanResults = [];
      let busy = false;
      let currentUserId = 0;
      let isAdminUser = false;
      let currentEntityFields = [];
      const $ = id => document.getElementById(id);
      const log = (...args) => console.log(LOG_PREFIX, ...args);
      const warn = (...args) => console.warn(LOG_PREFIX, ...args);
      const logError = (...args) => console.error(LOG_PREFIX, ...args);
      $('dateExample').textContent = formatDateTemplate('Y-m-d', new Date());


      // Функции

      function isSupportedFieldType(field) {
        const type = String(field.USER_TYPE_ID || field.userTypeId || '').toLowerCase();
        return ['address', 'boolean', 'date', 'datetime', 'money', 'enumeration', 'url', 'string', 'integer', 'double'].includes(type);
      }

      function renderEntityFieldsReference(search = '') {
        const container = $('entityFieldsList');
        if (!container) return;

        const filteredFields = currentEntityFields.filter(field => `${field.name} ${field.id}`.toLowerCase().includes(search.toLowerCase()));

        container.innerHTML = '';

        if (!filteredFields.length) {
          container.textContent = currentEntityFields.length ? 'Ничего не найдено' : 'Поля не загружены';
          return;
        }

        filteredFields.forEach(field => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'entity-field-item';

          const name = document.createElement('span');
          name.textContent = field.name;

          const id = document.createElement('span');
          id.textContent = field.id;

          button.append(name, id);

          button.addEventListener('click', () => {
            const template = `{{ПОЛЕ~${field.id}}}`;
            const textarea = document.createElement('textarea');

            textarea.value = template;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();

            try {
              const copied = document.execCommand('copy');
              if (!copied) throw new Error('Copy failed');

              const oldText = name.textContent;
              name.textContent = 'Скопировано!';
              setTimeout(() => name.textContent = oldText, 1200);
            } catch (error) {
              console.error('Ошибка копирования:', error);
              alert('Не удалось скопировать. Скопируй вручную: ' + template);
            } finally {
              textarea.remove();
            }
          });

          container.appendChild(button);
        });
      }

      function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, char => ({
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#039;'
        } [char]));
      }

      function setMessage(text, className = 'muted') {
        $('message').className = className;
        $('message').textContent = text;
      }

      function setBusy(value) {
        busy = value;
        $('createButton').disabled = value || !$('entitySelect').value;
        $('entitySelect').disabled = value;
        $('deleteButton').disabled = value || !$('entitySelect').value;
        $('settingButton').disabled = value || !$('entitySelect').value;
      }

      function apiPage(method, params = {}) {
        const startedAt = performance.now();
        return new Promise((resolve, reject) => {
          BX24.callMethod(method, params, function(response) {
            const ms = Math.round(performance.now() - startedAt);
            if (response.error()) {
              const error = new Error(
                response.error() + ': ' + (response.error_description() || '')
              );
              logError('REST <-', method, 'ошибка за', ms, 'мс:', error.message);
              reject(error);
              return;
            }
            const answer = response.answer || {};
            log('REST ', method, 'OK за', ms, 'мс', {
              total: answer.total,
              next: answer.next,
              data: response.data()
            });
            resolve({
              data: response.data(),
              next: answer.next,
              total: answer.total
            });
          });
        });
      }
      async function api(method, params = {}) {
        return (await apiPage(method, params)).data;
      }
      async function getAll(method, params = {}, extract = data => data) {
        let start = 0;
        const all = [];
        while (true) {
          const page = await apiPage(method, {
            ...params,
            start
          });
          const batch = extract(page.data);
          if (Array.isArray(batch)) {
            all.push(...batch);
          }
          if (page.next == null) {
            break;
          }
          start = Number(page.next);
        }
        return all;
      }

      function requiredEventFor(entity) {
        return entity.kind === 'smart' ? SMART_EVENT : entity.event;
      }
      async function ensureEventBindings() {
        const configured = scanResults.filter(x => x.configured);
        const requiredEvents = new Set(
          configured.map(requiredEventFor).filter(Boolean)
        );
        log('Нужные события:', [...requiredEvents]);
        if (!requiredEvents.size) {
          warn('Нет настроенных сущностей - события не регистрируем');
          return {
            bound: [],
            existing: [],
            removed: [],
            errors: []
          };
        }
        const registered = await api('event.get', {});
        const ours = (Array.isArray(registered) ? registered : []).filter(item => item.handler === HANDLER_URL);
        log('Все зарегистрированные события приложения:', registered);
        log('События на наш обработчик:', ours);
        const result = {
          bound: [],
          existing: [],
          removed: [],
          errors: []
        };
        for (const eventName of requiredEvents) {
          try {
            const matches = ours.filter(item =>
              String(item.event).toUpperCase() === eventName
            );
            if (matches.length) {
              result.existing.push(eventName);
              if (matches.length > 1) {
                warn('Найдены дубли регистрации:', eventName, matches);
                if (!isAdminUser) {
                  result.errors.push(
                    eventName + ': зарегистрировано ' + matches.length + ' раза, удалить дубли может только администратор - откройте приложение под администратором'
                  );
                  continue;
                }
                for (const duplicate of matches.slice(1)) {
                  await api('event.unbind', {
                    event: eventName,
                    handler: HANDLER_URL,
                    auth_type: duplicate.auth_type
                  });
                  result.removed.push(eventName + ' (auth_type ' + duplicate.auth_type + ')');
                }
              }
              continue;
            }
            const bindParams = {
              event: eventName,
              handler: HANDLER_URL
            };
            if (isAdminUser && currentUserId) {
              bindParams.auth_type = currentUserId;
            }
            await api('event.bind', bindParams);
            result.bound.push(eventName);
          } catch (error) {
            logError('Не удалось зарегистрировать', eventName, error);
            result.errors.push(eventName + ': ' + error.message);
          }
        }
        return result;
      }

      function isNumericType(type) {
        return NUMERIC_TYPES.includes(String(type).toLowerCase());
      }
      async function inspectStandard(entity) {
        const fields = await getAll(entity.method);

        const fieldsStatus = await Promise.all(FIELD_DEFINITIONS.map(async definition => {
          const fieldName = 'UF_CRM_' + definition.name;
          const listField = fields.find(item => item.FIELD_NAME === fieldName) || null;
          let field = listField;

          if (listField && listField.ID) {
            try {
              field = await api(entity.method.replace('.list', '.get'), {
                id: listField.ID
              });
            } catch (error) {
              console.warn('Не удалось получить подробные данные поля:', fieldName, error);
            }
          }

          const actualType = field ? String(field.USER_TYPE_ID || '').toLowerCase() : '';
          return {
            key: definition.name,
            label: definition.label,
            fieldName,
            field,
            exists: Boolean(field),
            actualType,
            correctType: Boolean(field) && actualType === definition.type
          };
        }));

        const missingFields = fieldsStatus.filter(item => !item.exists).map(item => item.label);
        const wrongTypeFields = fieldsStatus.filter(item => item.exists && !item.correctType).map(item => item.label + ' (тип: ' + item.actualType + ')');

        return {
          ...entity,
          kind: 'standard',
          fieldsStatus,
          missingFields,
          wrongTypeFields,
          configured: fieldsStatus.every(item => item.correctType),
          fieldExists: fieldsStatus.some(item => item.exists),
          error: null
        };
      }

      async function inspectSmart(entity) {
        const data = await api('userfieldconfig.list', {
          moduleId: 'crm',
          filter: {
            entityId: 'CRM_' + String(entity.configId)
          }
        });

        const entityFields = data && Array.isArray(data.fields) ? data.fields : [];

        const fieldsStatus = FIELD_DEFINITIONS.map(definition => {
          const fieldName = 'UF_CRM_' + String(entity.configId) + '_' + definition.name;
          const field = entityFields.find(item => item.fieldName === fieldName) || null;
          const actualType = field ? String(field.userTypeId || '').toLowerCase() : '';

          return {
            key: definition.name,
            label: definition.label,
            fieldName,
            field,
            exists: Boolean(field),
            actualType,
            correctType: Boolean(field) && actualType === definition.type
          };
        });

        const missingFields = fieldsStatus.filter(item => !item.exists).map(item => item.label);
        const wrongTypeFields = fieldsStatus.filter(item => item.exists && !item.correctType).map(item => item.label + ' (тип: ' + item.actualType + ')');

        return {
          ...entity,
          kind: 'smart',
          fieldsStatus,
          missingFields,
          wrongTypeFields,
          configured: fieldsStatus.every(item => item.correctType),
          fieldExists: fieldsStatus.some(item => item.exists),
          error: null
        };
      }

      async function loadEntities() {
        const standard = STANDARD_ENTITIES.map(e => ({
          ...e
        }));
        try {
          const user = await api('user.current', {});
          currentUserId = Number(user && user.ID) || 0;
          isAdminUser = Boolean(await api('user.admin', {}));
        } catch (error) {
          logError('Не удалось получить текущего пользователя:', error);
        }
        let smart = [];
        try {
          const types = await getAll(
            'crm.type.list', {},
            data => (data && Array.isArray(data.types) ? data.types : [])
          );
          smart = types.map(type => ({
            key: 'smart_' + type.id,
            title: type.title || ('Смарт-процесс ' + type.id),
            kind: 'smart',
            configId: type.id,
            entityTypeId: type.entityTypeId
          }));
        } catch (error) {
          logError('Не удалось получить смарт-процессы:', error);
          setMessage(
            'Не удалось загрузить смарт-процессы. Проверьте права приложения на CRM.',
            'warning'
          );
        }
        entities = standard.concat(smart);
        fillSelect();
        await refreshStatus();
      }

      function fillSelect() {
        const select = $('entitySelect');
        select.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Выберите CRM-сущность';
        select.appendChild(placeholder);
        entities.forEach(entity => {
          const option = document.createElement('option');
          option.value = entity.key;
          option.textContent = entity.title;
          select.appendChild(option);
        });
        $('createButton').disabled = true;
        $('deleteButton').disabled = true;
        $('settingButton').disabled = true;
      }
      async function refreshStatus() {
        setBusy(true);
        $('configured').textContent = 'Проверка полей…';
        $('unconfigured').textContent = 'Проверка полей…';
        const results = await Promise.all(entities.map(async entity => {
          try {
            return entity.kind === 'smart' ?
              await inspectSmart(entity) :
              await inspectStandard(entity);
          } catch (error) {
            logError('Ошибка проверки', entity.title, error);
            return {
              ...entity,
              configured: false,
              fieldExists: false,
              fieldsStatus: [],
              missingFields: FIELD_DEFINITIONS.map(item => item.label),
              wrongTypeFields: [],
              error: error.message
            };
          }
        }));
        scanResults = results;
        renderList('configured', results.filter(x => x.configured), true);
        renderList(
          'unconfigured',
          results.filter(x => !x.configured),
          false
        );
        let bindings = {
          bound: [],
          existing: [],
          removed: [],
          errors: []
        };
        try {
          bindings = await ensureEventBindings();
        } catch (error) {
          logError('Регистрация событий упала целиком:', error);
          bindings.errors.push(error.message);
        }
        const failed = results.filter(x => x.error).length;
        const lines = [
          'Проверка завершена. Сущностей проверено: ' + results.length + '.'
        ];
        if (failed) {
          lines.push('Не удалось проверить сущностей: ' + failed + '. Возможно, не хватает прав доступа.');
        }
        if (bindings.removed.length) {
          lines.push('Удалены дубли: ' + bindings.removed.join(', ') + '.');
        }
        if (bindings.errors.length) {
          lines.push('Ошибки регистрации событий:\n' + bindings.errors.join('\n'));
        }
        setMessage(
          lines.join('\n'),
          failed || bindings.errors.length ? 'warning' : 'muted'
        );
        setBusy(false);
        updateCreateButton();
      }

      function renderList(containerId, list, configured) {
        const container = $(containerId);
        if (!list.length) {
          container.textContent = configured ? 'Пока нет настроенных сущностей.' : 'Все проверенные сущности настроены.';
          return;
        }
        const table = document.createElement('table');
        table.innerHTML = `
      <thead>
        <tr>
          <th>Сущность</th>
          <th>Статус</th>
          <th>Действие</th>
        </tr>
      </thead>
      <tbody></tbody>`;
        const tbody = table.querySelector('tbody');
        list.forEach(entity => {
          const tr = document.createElement('tr');
          const statusDetails = [];
          if (entity.missingFields && entity.missingFields.length) {
            statusDetails.push('Не хватает полей: ' + entity.missingFields.join(', '));
          }
          if (entity.wrongTypeFields && entity.wrongTypeFields.length) {
            statusDetails.push('Неверный тип: ' + entity.wrongTypeFields.join(', '));
          }

          const status = entity.error ?
            '<span class="status warning">Ошибка проверки</span><div class="small">' + escapeHtml(entity.error) + '</div>' :
            configured ?
            '<span class="status ok">Все поля настроены</span>' :
            '<span class="status bad">Не настроена</span><div class="icon-tooltip"><i data-lucide="circle-alert"></i><span class="tooltip-text">' + escapeHtml(statusDetails.join('; ') || 'Не все четыре поля настроены') + '</span></div>';
          tr.innerHTML = `
        <td>
          <strong>${escapeHtml(entity.title)}</strong>
          ${entity.kind === 'smart'
            ? '<div class="icon-tooltip"><i data-lucide="circle-alert"></i><span class="tooltip-text"> Смарт-процесс · entityTypeId:' + escapeHtml(entity.entityTypeId) + '</span></div>'
            : ''}
        </td>
        <td>${status}</td>
        <td>
          <button type="button" class="secondary chooseEntity">Выбрать</button>
        </td>`;
          tr.querySelector('.chooseEntity').addEventListener('click', async () => {
            $('entitySelect').value = entity.key;
            await loadTextDefaultsForSelectedEntity();
            updateCreateButton();
            changeFunalNumber();
            window.scrollTo({
              top: 0,
              behavior: 'smooth'
            });
          });
          tbody.appendChild(tr);
        });
        container.innerHTML = '';
        container.appendChild(table);
        lucide.createIcons();
      }

      function updateCreateButton() {
        const key = $('entitySelect').value;
        $('createButton').disabled = busy || !key;
        $('deleteButton').disabled = busy || !$('entitySelect').value;
        $('settingButton').disabled = busy || !$('entitySelect').value;
      }


      function getFieldLabel(field) {
        const labels = [field.title, field.formLabel, field.EDIT_FORM_LABEL, field.LIST_COLUMN_LABEL, field.LIST_FILTER_LABEL, field.editFormLabel];
        for (const label of labels) {
          if (typeof label === 'string' && label.trim()) return label.trim();
          if (label && typeof label === 'object') {
            const value = label.ru || label.en || Object.values(label).find(v => typeof v === 'string' && v.trim());
            if (value) return value.trim();
          }
        }
        return field.FIELD_NAME || field.fieldName || '';
      }

      async function loadEntityFields(entity) {
        currentEntityFields = [];
        if (!entity) return;

        try {
          let fields = [];
          let userFields = [];

          if (entity.kind === 'smart') {
            const data = await api('crm.item.fields', {
              entityTypeId: Number(entity.entityTypeId)
            });
            const result = data.fields || {};

            fields = Object.entries(result).map(([id, field]) => ({
              id,
              name: getFieldLabel({
                ...field,
                FIELD_NAME: id
              })
            }));

            userFields = Object.entries(result)
              .filter(([id, field]) => id.startsWith('UF_CRM_') && isSupportedFieldType(field))
              .map(([id, field]) => ({
                id,
                name: getFieldLabel({
                  ...field,
                  FIELD_NAME: id
                })
              }));
          } else {
            const method = entity.method.replace('.userfield.list', '.fields');
            const data = await api(method);

            fields = Object.entries(data || {}).map(([id, field]) => ({
              id,
              name: getFieldLabel({
                ...field,
                FIELD_NAME: id
              })
            }));

            const rawFields = await getAll(entity.method);

            const detailedFields = await Promise.all(
              rawFields.map(field => api(entity.method.replace('.list', '.get'), {
                id: field.ID
              }))
            );

            userFields = detailedFields.map(field => field.field || field).filter(field => isSupportedFieldType(field)).map(field => ({
              id: field.FIELD_NAME,
              name: getFieldLabel(field)
            }));
          }

          const uniqueFields = new Map();

          [...fields, ...userFields].forEach(field => {
            if (!field.id || !field.name) return;
            const existing = uniqueFields.get(field.id);
            if (!existing || field.name !== field.id) uniqueFields.set(field.id, field);
          });

          currentEntityFields = Array.from(uniqueFields.values());

          renderEntityFieldsReference($('fieldSearch')?.value || '');

          console.log('CURRENT ENTITY FIELDS:', currentEntityFields);

        } catch (error) {
          console.error('Ошибка загрузки полей сущности:', error);
        }
      }


      async function loadTextDefaultsForSelectedEntity() {
        const key = $('entitySelect').value;
        const selected = scanResults.find(item => item.key === key);
        const entity = entities.find(item => item.key === key);

        await loadEntityFields(entity);

        const readDefault = fieldStatus => {
          if (!fieldStatus || !fieldStatus.field) return '';
          const settings = fieldStatus.field.settings || fieldStatus.field.SETTINGS || {};
          const value = settings.DEFAULT_VALUE;
          return value == null ? '' : String(value);
        };

        const readName = fieldStatus => {
          if (!fieldStatus || !fieldStatus.field) return '';
          const value = fieldStatus.field.EDIT_FORM_LABEL.ru || null;
          return value == null ? '' : String(value);
        };

        const stringFieldName = selected && selected.fieldsStatus ?
          selected.fieldsStatus.find(item => item.key === STRING_FIELD_NAME) :
          null;
        const fieldName = readName(stringFieldName);

        const config = selected && selected.fieldsStatus ?
          selected.fieldsStatus.find(item => item.key === CONFIG_FIELD_NAME) :
          null;
        const JSONConfig = readDefault(config);
        const dataConfig = JSONConfig == '' ? '' : JSON.parse(JSONConfig);

        $('numerationFieldName').value = fieldName == '' ? '' : fieldName;
        $('textFull').value = dataConfig == '' ? '{{НОМЕР}}' : dataConfig.fullText;
        $('minNumber').value = dataConfig == '' ? 1 : dataConfig.minNumber;
        $('NoOverwriteNumber').checked = dataConfig == '' ? false : dataConfig.NoOverwriteNumber == "Y" ? true : false;
        $('continueInternalNumbering').checked = dataConfig == '' ? false : dataConfig.continueInternalNumbering == "Y" ? true : false;
        $('newDateNumeration').value = dataConfig == '' ? 'none' : dataConfig.newDateNumeration || 'none';

        if ($('NoOverwriteNumber').checked) {
          $('continueInternalNumbering').disabled = false;
          $('spanCIN').classList.remove("disabled");
        } else {
          $('continueInternalNumbering').disabled = true;
          $('spanCIN').classList.add("disabled");
        }
      }

      async function createStandardField(entity, status, textValues) {
        const results = [];
        const updateMethod = entity.method.replace('.list', '.update');

        for (const definition of FIELD_DEFINITIONS) {
          const existing = status.fieldsStatus.find(item => item.key === definition.name);
          const customLabel = $('numerationFieldName').value.trim();
          const fieldLabel = definition.name === STRING_FIELD_NAME && customLabel ? customLabel : definition.label;

          if (existing && existing.exists) {
            if (!existing.correctType) {
              warn('Поле уже существует с другим типом, пропускаем:', existing.fieldName, existing.actualType);
              continue;
            }

            if (definition.name === CONFIG_FIELD_NAME) {
              const fieldId = existing.field.ID || existing.field.id;
              if (!fieldId) {
                throw new Error('Не найден ID поля ' + existing.fieldName + ' для обновления DEFAULT_VALUE');
              }

              const settings = existing.field.SETTINGS || existing.field.settings || {};
              results.push(await api(updateMethod, {
                moduleId: 'crm',
                id: fieldId,
                fields: {
                  SETTINGS: {
                    ...settings,
                    DEFAULT_VALUE: textValues
                  }
                }
              }));
            }

            if (definition.name === STRING_FIELD_NAME) {
              const fieldId = existing.field.ID || existing.field.id;
              if (!fieldId) {
                throw new Error('Не найден ID поля ' + existing.fieldName + ' для обновления label');
              }

              results.push(await api(updateMethod, {
                moduleId: 'crm',
                id: fieldId,
                fields: {
                  EDIT_FORM_LABEL: fieldLabel,
                  LIST_COLUMN_LABEL: fieldLabel,
                  LIST_FILTER_LABEL: fieldLabel
                }
              }));
            }

            continue;
          }

          const editInList = definition.name === CONFIG_FIELD_NAME ? 'N' : 'Y';

          const field = {
            FIELD_NAME: definition.name,
            USER_TYPE_ID: definition.type,
            XML_ID: definition.name,
            SORT: definition.sort,
            MULTIPLE: 'N',
            MANDATORY: 'N',
            SHOW_FILTER: 'N',
            EDIT_IN_LIST: editInList,
            IS_SEARCHABLE: 'N',
            LABEL: fieldLabel
          };

          if (definition.name === CONFIG_FIELD_NAME) {
            field.SETTINGS = {
              DEFAULT_VALUE: textValues
            };
          }

          results.push(await api(entity.addMethod, {
            fields: field
          }));
        }

        return results;
      }

      async function createSmartField(entity, status, textValues) {
        const entityId = 'CRM_' + String(entity.configId);
        const results = [];

        for (const definition of FIELD_DEFINITIONS) {
          const existing = status.fieldsStatus.find(item => item.key === definition.name);
          const customLabel = $('numerationFieldName').value.trim();
          const fieldLabel = definition.name === STRING_FIELD_NAME && customLabel ? customLabel : definition.label;

          if (existing && existing.exists) {
            if (!existing.correctType) {
              warn('Поле смарт-процесса уже существует с другим типом, пропускаем:', existing.fieldName, existing.actualType);
              continue;
            }

            if (definition.name === CONFIG_FIELD_NAME) {
              const fieldId = existing.field.id || existing.field.ID;
              if (!fieldId) {
                throw new Error('Не найден ID поля ' + existing.fieldName + ' для обновления DEFAULT_VALUE');
              }

              const settings = existing.field.settings || existing.field.SETTINGS || {};
              results.push(await api('userfieldconfig.update', {
                moduleId: 'crm',
                id: fieldId,
                field: {
                  settings: {
                    ...settings,
                    DEFAULT_VALUE: textValues
                  }
                }
              }));
            }

            if (definition.name === STRING_FIELD_NAME) {
              const fieldId = existing.field.ID || existing.field.id;
              if (!fieldId) {
                throw new Error('Не найден ID поля ' + existing.fieldName + ' для обновления label');
              }

              results.push(await api(updateMethod, {
                moduleId: 'crm',
                id: fieldId,
                fields: {
                  EDIT_FORM_LABEL: fieldLabel,
                  LIST_COLUMN_LABEL: fieldLabel,
                  LIST_FILTER_LABEL: fieldLabel
                }
              }));
            }

            continue;
          }

          const editInList = definition.name === CONFIG_FIELD_NAME ? 'N' : 'Y';

          const field = {
            entityId: entityId,
            fieldName: 'UF_' + entityId + '_' + definition.name,
            userTypeId: definition.type,
            xmlId: definition.name,
            sort: definition.sort,
            multiple: 'N',
            mandatory: 'N',
            showFilter: 'N',
            editInList: editInList,
            isSearchable: 'N',
            editFormLabel: {
              ru: fieldLabel
            }
          };

          if (definition.name === CONFIG_FIELD_NAME) {
            field.settings = {
              DEFAULT_VALUE: textValues
            };
          }

          results.push(await api('userfieldconfig.add', {
            moduleId: 'crm',
            field: field
          }));
        }

        return results;
      }

      async function createSelectedField() {
        const key = $('entitySelect').value;
        const entity = entities.find(item => item.key === key);
        if (!entity || busy) return;

        const textValues = `{
          "fullText": "${$('textFull').value}",
          "NoOverwriteNumber": "${$('NoOverwriteNumber').checked ? "Y" : "N"}",
          "continueInternalNumbering": "${$('continueInternalNumbering').checked ? "Y" : "N"}",
          "minNumber": ${$('minNumber').value},
          "newDateNumeration": "${$('newDateNumeration').value}"
        }`;

        setBusy(true);
        setMessage('Проверяем поля, создаём недостающие…');

        try {
          const status = entity.kind === 'smart' ?
            await inspectSmart(entity) :
            await inspectStandard(entity);

          const changed = entity.kind === 'smart' ?
            await createSmartField(entity, status, textValues) :
            await createStandardField(entity, status, textValues);

          await refreshStatus();

          const updated = scanResults.find(item => item.key === key);

          if (updated && updated.configured) {
            setMessage(
              'Нумератор для сущности "' + entity.title + '" настроен.',
              'ok'
            );
          } else {
            const details = [];
            if (updated && updated.missingFields && updated.missingFields.length) {
              details.push('Не хватает: ' + updated.missingFields.join(', '));
            }
            if (updated && updated.wrongTypeFields && updated.wrongTypeFields.length) {
              details.push('Неверный тип: ' + updated.wrongTypeFields.join(', '));
            }

            setMessage(
              'Операция завершена не полностью для "' + entity.title + '". ' +
              (details.join('; ') || 'Проверьте журнал и права приложения.'),
              'warning'
            );
          }
        } catch (error) {
          logError('Ошибка создания/обновления полей:', error);
          setMessage('Ошибка создания/обновления полей: ' + error.message, 'bad');
          setBusy(false);
          updateCreateButton();
        }
      }

      function minNumberCheck() {
        let minNumber = $('minNumber').value;
        if (minNumber > 10) $('minNumber').value = 10;
        if (minNumber < 1 && minNumber !== null && minNumber !== '') $('minNumber').value = 1;
      }

      function formatDateTemplate(format, date) {
        const parts = new Intl.DateTimeFormat('ru-RU', {
          day: 'numeric',
          month: 'long',
          year: 'numeric'
        }).formatToParts(date);

        const values = {
          d: String(date.getDate()).padStart(2, '0'),
          m: String(date.getMonth() + 1).padStart(2, '0'),
          M: parts.find(p => p.type === 'month').value,
          Y: String(date.getFullYear())
        };

        // Без формата — полная дата
        if (!format) {
          return `${values.d}.${values.m}.${values.Y}`;
        }

        // Заменяем только обозначения даты,
        // сохраняя все остальные символы
        return format.replace(/[dmMY]/g, char => values[char]);
      }

      function changeFunalNumber() {
        let txtFull = $('textFull').value;
        let minNumber = $('minNumber').value;
        let testNumber = "1";
        let testNumberLength = testNumber.length;

        if (minNumber > testNumberLength) {
          for (let i = 0; i < minNumber - testNumberLength; i++) {
            testNumber = "0" + testNumber;
          }
        }

        let date = new Date();

        txtFull = txtFull.replace(
          /\{\{ДАТА(?:~([^}]*))?\}\}/g,
          (match, format) => formatDateTemplate(format ?? '', date)
        );

        txtFull = txtFull.replace(/\{\{ПОЛЕ~([^}]+)\}\}/g, (match, fieldId) => {
          const field = currentEntityFields.find(item => item.id.toLowerCase() === fieldId.trim().toLowerCase());
          return field ? `{${field.name}}` : match;
        });

        txtFull = txtFull.replaceAll("{{НОМЕР}}", testNumber);

        $('finalNumber').innerText = txtFull;
      }


      /*
       * Удаляет созданные приложением поля выбранной CRM-сущности.
       * Удаляются только поля из FIELD_DEFINITIONS.
       */
      async function deleteStandardField(entity, status) {
        const results = [];

        // crm.deal.userfield.list -> crm.deal.userfield.delete
        const deleteMethod = entity.method.replace('.list', '.delete');

        for (const definition of FIELD_DEFINITIONS) {
          const existing = status.fieldsStatus.find(
            item => item.key === definition.name
          );

          if (!existing || !existing.exists) {
            continue;
          }

          const fieldId = existing.field.ID || existing.field.id;

          if (!fieldId) {
            throw new Error(
              'Не найден ID поля ' + existing.fieldName
            );
          }

          const result = await api(deleteMethod, {
            id: fieldId
          });

          results.push({
            fieldName: existing.fieldName,
            id: fieldId,
            result
          });
        }

        return results;
      }

      async function deleteSmartField(entity, status) {
        const results = [];

        for (const definition of FIELD_DEFINITIONS) {
          const existing = status.fieldsStatus.find(
            item => item.key === definition.name
          );

          if (!existing || !existing.exists) {
            continue;
          }

          const fieldId = existing.field.id || existing.field.ID;

          if (!fieldId) {
            throw new Error(
              'Не найден ID поля смарт-процесса ' + existing.fieldName
            );
          }

          const result = await api('userfieldconfig.delete', {
            moduleId: 'crm',
            id: fieldId
          });

          results.push({
            fieldName: existing.fieldName,
            id: fieldId,
            result
          });
        }

        return results;
      }

      async function removeEventBindingsForEntity(entity) {
        const result = {
          removed: [],
          skipped: [],
          errors: []
        };

        const eventName = requiredEventFor(entity);

        if (!eventName) {
          return result;
        }

        // Проверяем остальные сущности, кроме удаляемой.
        // Например, ONCRMDYNAMICITEMADD может использоваться
        // несколькими смарт-процессами.
        const stillRequired = scanResults.some(item =>
          item.key !== entity.key &&
          item.configured &&
          requiredEventFor(item) === eventName
        );

        if (stillRequired) {
          result.skipped.push(eventName);
          return result;
        }

        const registered = await api('event.get', {});

        const ours = (Array.isArray(registered) ? registered : [])
          .filter(item =>
            item.handler === HANDLER_URL &&
            String(item.event).toUpperCase() === eventName
          );

        for (const binding of ours) {
          try {
            const params = {
              event: eventName,
              handler: HANDLER_URL
            };

            // Сохраняем контекст регистрации, если он присутствует.
            if (
              binding.auth_type !== undefined &&
              binding.auth_type !== null
            ) {
              params.auth_type = binding.auth_type;
            }

            await api('event.unbind', params);

            result.removed.push(eventName);
          } catch (error) {
            result.errors.push(eventName + ': ' + error.message);

            logError(
              'Не удалось удалить регистрацию события:',
              eventName,
              error
            );
          }
        }

        return result;
      }

      async function deleteSelectedField() {
        const key = $('entitySelect').value;
        const entity = entities.find(item => item.key === key);

        if (!entity || busy) return;

        const confirmed = window.confirm(
          'Удалить все четыре поля авто-нумерации сущности "' +
          entity.title +
          '" и отвязать больше не нужные события приложения?\n\n' +
          'Удаление полей может привести к потере хранящихся в них данных.'
        );

        if (!confirmed) return;

        setBusy(true);
        setMessage('Удаляем поля и проверяем регистрации событий…');

        try {
          // Повторно проверяем актуальное состояние полей.
          const status = entity.kind === 'smart' ?
            await inspectSmart(entity) :
            await inspectStandard(entity);

          // Удаляем поля в зависимости от типа сущности.
          const deletedFields = entity.kind === 'smart' ?
            await deleteSmartField(entity, status) :
            await deleteStandardField(entity, status);

          // Отвязываем событие, только если оно больше
          // не требуется другим настроенным сущностям.
          const eventResult = await removeEventBindingsForEntity(entity);

          // Перепроверяем поля и обновляем интерфейс.
          await refreshStatus();

          const messages = [
            'Операция удаления завершена для "' + entity.title + '".',
            'Удалено полей: ' + deletedFields.length + '.'
          ];

          if (eventResult.removed.length) {
            messages.push(
              'Удалены регистрации событий: ' +
              eventResult.removed.join(', ') + '.'
            );
          }

          if (eventResult.skipped.length) {
            messages.push(
              'События оставлены, поскольку нужны другим сущностям: ' +
              eventResult.skipped.join(', ') + '.'
            );
          }

          if (eventResult.errors.length) {
            messages.push(
              'Ошибки удаления событий:\n' +
              eventResult.errors.join('\n')
            );
          }

          setMessage(
            messages.join('\n'),
            eventResult.errors.length ? 'warning' : 'ok'
          );
        } catch (error) {
          logError('Ошибка удаления полей:', error);

          setMessage(
            'Ошибка удаления: ' + error.message +
            '. Часть полей могла быть удалена. Проверьте состояние сущности.',
            'bad'
          );
        } finally {
          setBusy(false);
          updateCreateButton();
        }
      }




      // Ивенты
      $('entitySelect').addEventListener('change', async () => {
        await loadTextDefaultsForSelectedEntity();
        updateCreateButton();
        changeFunalNumber();
      });
      $('textFull').addEventListener('input', changeFunalNumber);
      $('minNumber').addEventListener('input', () => {
        minNumberCheck();
        changeFunalNumber();
      });
      $('fieldSearch').addEventListener('input', () => {
        renderEntityFieldsReference($('fieldSearch').value);
      });
      $('minNumber').addEventListener('blur', () => {
        let minNumber = $('minNumber').value;
        if (minNumber === null || minNumber === '') $('minNumber').value = 1;
      });
      $('createButton').addEventListener('click', createSelectedField);
      $('settingButton').addEventListener('click', () => {
        $('settingsSection').classList.toggle('collapsed');
      });
      $('deleteButton').addEventListener('click', deleteSelectedField);
      $('NoOverwriteNumber').addEventListener('change', () => {
        if ($('NoOverwriteNumber').checked) {
          $('continueInternalNumbering').disabled = false;
          $('spanCIN').classList.remove("disabled");
        } else {
          $('continueInternalNumbering').disabled = true;
          $('spanCIN').classList.add("disabled");
        }
      });


      document.querySelectorAll('.entity-tabs .tab').forEach(tab => {
        tab.addEventListener('click', () => {
          const target = tab.dataset.tab;

          document.querySelectorAll('.entity-tabs .tab').forEach(item => item.classList.toggle('active', item === tab));

          $('configured').hidden = target !== 'configured';
          $('unconfigured').hidden = target !== 'unconfigured';
        });
      });

      // Уведомления
      if (window.self === window.top) {
        warn('Страница открыта вне Битрикс24 - BX24.js работает только во фрейме портала');
        setMessage('Страница открыта напрямую, а не из Битрикс24. Откройте приложение в портале: меню "Приложения" -> "Авто нумерация".', 'bad');
        return;
      }
      if (!window.BX24) {
        logError('BX24.js не загрузился или не смог инициализироваться');
        setMessage('BX24.js не загрузился. Проверьте доступность api.bitrix24.com и консоль браузера.', 'bad');
        return;
      }
      BX24.init(function() {
        loadEntities()
          .catch(error => {
            logError('Ошибка загрузки CRM:', error);
            setMessage('Ошибка загрузки CRM: ' + error.message, 'bad');
          })
          .finally(() => {
            BX24.installFinish();
          });
      });


    })();
  </script>
</body>

</html>