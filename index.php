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
                  <span>Подставляет значение выбранного поля. Для большинства типов полей подставляется сохранённое значение.</span>
                  <span>Для полей типов «список», «пользователь», «сделка», «лид», «контакт» и «компания» подставляется название элемента вместо его ID.</span>
                  <code class="attention">ВАЖНО! Поле должно быть заполнено при создании элемента</code>
                </div>
                <div class="reference-item">
                  <strong>Формат поля</strong>
                  <span>Можно указать собственный формат: <code>{{ПОЛЕ~title}}</code></span>
                </div>
                <div class="reference-example">
                  <span>Пример:</span>
                  <code>{{ПОЛЕ~title}}/{{ПОЛЕ~ufCrm8_1796101274571}}</code>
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
              <input type="checkbox" id="noOverwriteNumber">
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
    <button id="migrateButton" type="button" class="secondary" disabled>
      <i data-lucide="refresh-cw"></i> Обновить старую версию
    </button>
  </div>

  <script>
    (function() {
      'use strict';
      lucide.createIcons();
      /**
       * ПЕРЕМЕННЫЕ И КОНСТАНТЫ
       */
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
      const OLD_HANDLER_URL = 'https://bitrix.bg59.online/Apps/AutoNumerationApp/handler.php?key=b3faf5b59faee6b97dced60141d976d0984dab72496639c2';
      const NUMERIC_TYPES = ['integer', 'double'];
      const LOG_PREFIX = '[Integer auto numeration]';
      const STANDARD_ENTITIES = [{
          key: 'deal',
          title: 'Сделки',
          entityTypeId: 2,
          method: 'crm.deal.userfield.list',
          addMethod: 'crm.deal.userfield.add',
          event: 'ONCRMDEALADD'
        },
        {
          key: 'lead',
          title: 'Лиды',
          entityTypeId: 1,
          method: 'crm.lead.userfield.list',
          addMethod: 'crm.lead.userfield.add',
          event: 'ONCRMLEADADD'
        },
        {
          key: 'contact',
          title: 'Контакты',
          entityTypeId: 3,
          method: 'crm.contact.userfield.list',
          addMethod: 'crm.contact.userfield.add',
          event: 'ONCRMCONTACTADD'
        },
        {
          key: 'company',
          title: 'Компании',
          entityTypeId: 4,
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


      /**
       * ФУНКЦИИ
       */

      // Рендер справочника полей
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

          const type = document.createElement('span');
          type.textContent = field.type || 'unknown';
          type.className = 'entity-field-type';

          button.append(name, id, type);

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
        updateCreateButton();
        $('entitySelect').disabled = value;
      }

      // Отправка api запроса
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

      // Обновление событий приложения
      async function ensureEventBindings() {
        const result = {
          bound: [],
          existing: [],
          removed: [],
          errors: []
        };

        const registered = await api('event.get', {});
        const allEvents = Array.isArray(registered) ? registered : [];

        log('Все зарегистрированные события:', allEvents);

        const oldBindings = allEvents.filter(item => item.handler === OLD_HANDLER_URL);

        for (const binding of oldBindings) {
          try {
            const params = {
              event: binding.event,
              handler: OLD_HANDLER_URL
            };

            if (binding.auth_type !== undefined && binding.auth_type !== null) {
              params.auth_type = binding.auth_type;
            }

            await api('event.unbind', params);
            result.removed.push(binding.event);
            log('Удалён старый обработчик:', binding.event);
          } catch (error) {
            result.errors.push(binding.event + ': не удалось удалить старый обработчик: ' + error.message);
            logError('Ошибка удаления старого обработчика:', binding, error);
          }
        }

        const configured = scanResults.filter(x => x.configured);
        const requiredEvents = new Set(configured.map(requiredEventFor).filter(Boolean));

        log('Нужные события:', [...requiredEvents]);

        const newBindings = allEvents.filter(item => item.handler === HANDLER_URL);

        for (const eventName of requiredEvents) {
          try {
            const matches = newBindings.filter(item => String(item.event).toUpperCase() === eventName);

            if (matches.length) {
              result.existing.push(eventName);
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

      // Проверка служебных полей стандартной CRM-сущности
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

      // Проверка служебных полей смарт-процесса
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

      // Загрузка стандартных сущностей и смарт-процессов CRM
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

      // Обновление статусов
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

      // Рендер списка настроенных и не настроенных сущностей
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
        const selected = scanResults.find(item => item.key === key);
        const isConfigured = Boolean(selected?.configured);

        $('createButton').innerHTML = isConfigured ?
          '<i data-lucide="refresh-cw"></i> Обновить' :
          '<i data-lucide="check"></i> Сохранить';

        lucide.createIcons();

        $('createButton').disabled = busy || !key;
        $('deleteButton').disabled = busy || !key;
        $('settingButton').disabled = busy || !key;
        $('migrateButton').disabled = busy;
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

      function toCamelCaseUf(fieldName) {
        if (!fieldName || !/^UF_CRM_/i.test(fieldName)) return fieldName;

        const match = fieldName.match(/^UF_CRM_(?:(\d+)_)?(.+)$/i);
        if (!match) return fieldName;

        const prefix = 'ufCrm' + (match[1] || '');
        const suffix = match[2];

        if (/^\d+$/.test(suffix)) return prefix + '_' + suffix;

        return prefix + suffix.toLowerCase().split('_').map(part => part.charAt(0).toUpperCase() + part.slice(1)).join('');
      }

      function toCamelCaseField(fieldName) {
        if (!fieldName) return fieldName;
        if (/^UF_CRM_/i.test(fieldName)) return toCamelCaseUf(fieldName);
        return fieldName.toLowerCase().replace(/_([a-z0-9])/g, (_, char) => char.toUpperCase());
      }

      // Загрузка и фильтрация полей CRM-сущности
      async function loadEntityFields(entity) {
        if (!entity || entity.entityTypeId == null || entity.entityTypeId === '' || !Number.isInteger(Number(entity.entityTypeId))) {
          throw new Error('Не определён entityTypeId для CRM-сущности: ' + (entity?.title || 'неизвестная сущность'));
        }

        const result = await api('crm.item.fields', {
          entityTypeId: Number(entity.entityTypeId)
        });
        const fieldsInfo = result?.fields ?? {};
        const fields = [];

        const normalizeFieldId = value => String(value).replace(/[^a-z0-9]/gi, '').toLowerCase();

        for (const [id, info] of Object.entries(fieldsInfo)) {
          const normalizedId = normalizeFieldId(id);
          const isInternalField = FIELD_DEFINITIONS.some(def => normalizedId.endsWith(normalizeFieldId(def.name)));
          if (isInternalField) continue;

          const field = {
            id,
            name: info.title ?? info.formLabel ?? info.listColumnLabel ?? id,
            type: String(info.type ?? info.userTypeId ?? '').toLowerCase()
          };

          fields.push(field);
        }

        entity.fields = fields;
        currentEntityFields = fields;
        renderEntityFieldsReference($('fieldSearch').value);
      }

      // Загрузка сохранённых настроек нумерации выбранной сущности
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

        const readName = async fieldStatus => {
          if (!fieldStatus?.field) return '';
          const field = fieldStatus.field;
          const getLabel = value => typeof value === 'string' ? value : value?.ru || value?.en || (value && Object.values(value).find(v => typeof v === 'string')) || '';
          let label = getLabel(field.editFormLabel || field.EDIT_FORM_LABEL) || getLabel(field.listColumnLabel || field.LIST_COLUMN_LABEL) || getLabel(field.listFilterLabel || field.LIST_FILTER_LABEL);
          if (label) return label;
          const id = field.id || field.ID;
          if (id) {
            try {
              const result = await api('userfieldconfig.get', {
                moduleId: 'crm',
                id
              });
              const configField = result?.field || {};
              label = getLabel(configField.editFormLabel || configField.EDIT_FORM_LABEL) || getLabel(configField.listColumnLabel || configField.LIST_COLUMN_LABEL) || getLabel(configField.listFilterLabel || configField.LIST_FILTER_LABEL);
              if (label) return label;
            } catch (error) {
              log('Не удалось получить название через userfieldconfig.get:', error);
            }
          }
          return field.fieldName || field.FIELD_NAME || fieldStatus.fieldName || '';
        };

        const stringFieldName = selected?.fieldsStatus?.find(item => item.key === STRING_FIELD_NAME || item.field?.xmlId === STRING_FIELD_NAME || item.field?.XML_ID === STRING_FIELD_NAME) || null;
        const fieldName = await readName(stringFieldName);

        const config = selected?.fieldsStatus?.find(item => item.key === CONFIG_FIELD_NAME || item.field?.xmlId === CONFIG_FIELD_NAME || item.field?.XML_ID === CONFIG_FIELD_NAME) || null;
        const JSONConfig = readDefault(config);
        const dataConfig = JSONConfig == '' ? '' : JSON.parse(JSONConfig);

        $('numerationFieldName').value = fieldName == '' ? '' : fieldName;
        $('textFull').value = dataConfig == '' ? '{{НОМЕР}}' : dataConfig.fullText;
        $('minNumber').value = dataConfig == '' ? 1 : dataConfig.minNumber;
        $('noOverwriteNumber').checked = dataConfig == '' ? false : dataConfig.noOverwriteNumber == "Y" ? true : false;
        $('continueInternalNumbering').checked = dataConfig == '' ? false : dataConfig.continueInternalNumbering == "Y" ? true : false;
        $('newDateNumeration').value = dataConfig == '' ? 'none' : dataConfig.newDateNumeration || 'none';

        if ($('noOverwriteNumber').checked) {
          $('continueInternalNumbering').disabled = false;
          $('spanCIN').classList.remove("disabled");
        } else {
          $('continueInternalNumbering').disabled = true;
          $('spanCIN').classList.add("disabled");
        }
      }

      // Создание служебных полей для стандартной сущности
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

      // Создание служебных полей для смарт-процесса
      async function createSmartField(entity, status, textValues) {
        const entityId = 'CRM_' + String(entity.configId);
        const results = [];
        const parsedTextValues = parseNumerationConfig(textValues);

        for (const definition of FIELD_DEFINITIONS) {
          const existing = status.fieldsStatus.find(item => item.key === definition.name);
          const customLabel = $('numerationFieldName').value.trim();
          const fieldLabel = definition.name === STRING_FIELD_NAME && customLabel ? customLabel : definition.label;

          if (existing && existing.exists) {
            if (!existing.correctType) continue;

            if (definition.name === CONFIG_FIELD_NAME) {
              const fieldId = existing.field.id || existing.field.ID;
              if (!fieldId) throw new Error('Не найден ID поля ' + existing.fieldName + ' для обновления DEFAULT_VALUE');

              const settings = existing.field.settings || existing.field.SETTINGS || {};
              const oldRawConfig = settings.DEFAULT_VALUE || '';
              const currentConfig = oldRawConfig ? parseNumerationConfig(oldRawConfig) : {};
              const mergedConfig = {
                ...currentConfig,
                ...parsedTextValues
              };
              const configValue = JSON.stringify(buildNumerationConfig(parsedTextValues.fullText, mergedConfig));

              results.push(await api('userfieldconfig.update', {
                moduleId: 'crm',
                id: fieldId,
                field: {
                  settings: {
                    ...settings,
                    DEFAULT_VALUE: configValue
                  }
                }
              }));
            }

            if (definition.name === STRING_FIELD_NAME) {
              const fieldId = existing.field.ID || existing.field.id;
              if (!fieldId) throw new Error('Не найден ID поля ' + existing.fieldName + ' для обновления label');

              results.push(await api('userfieldconfig.update', {
                moduleId: 'crm',
                id: fieldId,
                field: {
                  editFormLabel: {
                    ru: fieldLabel
                  },
                  listColumnLabel: {
                    ru: fieldLabel
                  },
                  listFilterLabel: {
                    ru: fieldLabel
                  }
                }
              }));
            }

            continue;
          }

          const field = {
            entityId,
            fieldName: 'UF_' + entityId + '_' + definition.name,
            userTypeId: definition.type,
            xmlId: definition.name,
            sort: definition.sort,
            multiple: 'N',
            mandatory: 'N',
            showFilter: 'N',
            editInList: definition.name === CONFIG_FIELD_NAME ? 'N' : 'Y',
            isSearchable: 'N',
            editFormLabel: {
              ru: fieldLabel
            }
          };

          if (definition.name === CONFIG_FIELD_NAME) {
            field.settings = {
              DEFAULT_VALUE: JSON.stringify(buildNumerationConfig(parsedTextValues.fullText, parsedTextValues))
            };
          }

          results.push(await api('userfieldconfig.add', {
            moduleId: 'crm',
            field
          }));
        }

        return results;
      }

      // Создание и настройка служебных полей выбранной сущности
      async function createSelectedField() {
        const key = $('entitySelect').value;
        const entity = entities.find(item => item.key === key);
        if (!entity || busy) return;

        const textValues = JSON.stringify(buildNumerationConfig($('textFull').value, {
          noOverwriteNumber: $('noOverwriteNumber').checked ? 'Y' : 'N',
          continueInternalNumbering: $('continueInternalNumbering').checked ? 'Y' : 'N',
          minNumber: Number($('minNumber').value),
          newDateNumeration: $('newDateNumeration').value
        }));

        setBusy(true);
        setMessage('Проверяем поля, создаём недостающие…');

        try {
          const status = entity.kind === 'smart' ? await inspectSmart(entity) : await inspectStandard(entity);

          const saveResults = entity.kind === 'smart' ? await createSmartField(entity, status, textValues) : await createStandardField(entity, status, textValues);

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

        if (!format) {
          return `${values.d}.${values.m}.${values.Y}`;
        }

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

      // Удаление служебных полей для стандартной сущности
      async function deleteStandardField(entity, status) {
        const results = [];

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

      // Удаление служебных полей для смарт-процесса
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

      // Удаление служебных полей и ненужных регистраций событий выбранной сущности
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
          const status = entity.kind === 'smart' ?
            await inspectSmart(entity) :
            await inspectStandard(entity);

          const deletedFields = entity.kind === 'smart' ?
            await deleteSmartField(entity, status) :
            await deleteStandardField(entity, status);

          const eventResult = await removeEventBindingsForEntity(entity);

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

      const LEGACY_BEFORE_FIELD = 'TEXT_BEFORE_AUTO_NUMERATION';
      const LEGACY_AFTER_FIELD = 'TEXT_AFTER_AUTO_NUMERATION';

      function getFieldSettings(field) {
        return field ? (field.SETTINGS || field.settings || {}) : {};
      }

      function getFieldId(field) {
        return field ? (field.ID || field.id) : null;
      }

      function getFieldName(field, smart) {
        return smart ? field.fieldName : field.FIELD_NAME;
      }

      function getEntityFieldName(entity, name) {
        return entity.kind === 'smart' ? 'UF_CRM_' + entity.configId + '_' + name : 'UF_CRM_' + name;
      }

      async function getMigrationFields(entity) {
        if (entity.kind === 'smart') {
          const data = await api('userfieldconfig.list', {
            moduleId: 'crm',
            filter: {
              entityId: 'CRM_' + entity.configId
            }
          });
          return data && Array.isArray(data.fields) ? data.fields : [];
        }
        return await getAll(entity.method);
      }

      function getFieldDefault(field) {
        const value = getFieldSettings(field).DEFAULT_VALUE;
        return value == null ? '' : String(value);
      }

      function parseNumerationConfig(value) {
        if (!value) return {};
        let config;
        try {
          config = typeof value === 'string' ? JSON.parse(value) : value;
        } catch (error) {
          throw new Error('В CONFIG_AUTO_NUMERATION хранится некорректный JSON. Автоматическая миграция остановлена, старые поля не удалены.');
        }
        if (!config || typeof config !== 'object' || Array.isArray(config)) throw new Error('Некорректная структура CONFIG_AUTO_NUMERATION.');
        return config;
      }

      function buildNumerationConfig(fullText, existingConfig = {}) {
        return {
          fullText,
          noOverwriteNumber: existingConfig.noOverwriteNumber === 'Y' ? 'Y' : 'N',
          continueInternalNumbering: existingConfig.continueInternalNumbering === 'Y' ? 'Y' : 'N',
          minNumber: existingConfig.minNumber == null || existingConfig.minNumber === '' ? 0 : Number(existingConfig.minNumber),
          newDateNumeration: ['none', 'day', 'month', 'year'].includes(existingConfig.newDateNumeration) ? existingConfig.newDateNumeration : 'none'
        };
      }

      async function updateNumerationConfig(entity, configField, configValue) {
        const id = getFieldId(configField);
        if (!id) throw new Error('Не найден ID CONFIG_AUTO_NUMERATION.');

        if (entity.kind === 'smart') {
          return await api('userfieldconfig.update', {
            moduleId: 'crm',
            id,
            field: {
              settings: {
                ...getFieldSettings(configField),
                DEFAULT_VALUE: configValue
              }
            }
          });
        }

        return await api(entity.method.replace('.list', '.update'), {
          id,
          fields: {
            SETTINGS: {
              ...getFieldSettings(configField),
              DEFAULT_VALUE: configValue
            }
          }
        });
      }

      // Сохранение и проверка конфигурации при обновлении нумерации
      async function saveMigrationConfig(entity, configField, fullText) {
        const existingConfig = parseNumerationConfig(getFieldDefault(configField));
        const config = buildNumerationConfig(fullText, existingConfig);
        const configValue = JSON.stringify(config);

        if (configField) {
          await updateNumerationConfig(entity, configField, configValue);
        } else if (entity.kind === 'smart') {
          await api('userfieldconfig.add', {
            moduleId: 'crm',
            field: {
              entityId: 'CRM_' + entity.configId,
              fieldName: getEntityFieldName(entity, 'CONFIG_AUTO_NUMERATION'),
              userTypeId: 'string',
              xmlId: 'CONFIG_AUTO_NUMERATION',
              sort: 130,
              multiple: 'N',
              mandatory: 'N',
              showFilter: 'N',
              editInList: 'Y',
              isSearchable: 'N',
              editFormLabel: {
                ru: 'Конфигурация автонумерации'
              },
              settings: {
                DEFAULT_VALUE: configValue
              }
            }
          });
        } else {
          await api(entity.addMethod, {
            fields: {
              FIELD_NAME: 'CONFIG_AUTO_NUMERATION',
              USER_TYPE_ID: 'string',
              XML_ID: 'CONFIG_AUTO_NUMERATION',
              SORT: 130,
              MULTIPLE: 'N',
              MANDATORY: 'N',
              SHOW_FILTER: 'N',
              EDIT_IN_LIST: 'Y',
              IS_SEARCHABLE: 'N',
              LABEL: 'Конфигурация автонумерации',
              SETTINGS: {
                DEFAULT_VALUE: configValue
              }
            }
          });
        }

        const fieldsAfterSave = await getMigrationFields(entity);
        const savedConfig = fieldsAfterSave.find(field => getFieldName(field, entity.kind === 'smart') === getEntityFieldName(entity, 'CONFIG_AUTO_NUMERATION'));

        if (!savedConfig) throw new Error('Поле CONFIG_AUTO_NUMERATION не найдено после сохранения.');

        const savedValue = parseNumerationConfig(getFieldDefault(savedConfig));

        for (const [key, value] of Object.entries(config)) {
          if (savedValue[key] !== value) throw new Error('Проверка конфигурации не пройдена: параметр ' + key + ' не совпадает.');
        }
      }

      async function deleteLegacyField(entity, field) {
        const id = getFieldId(field);
        if (!id) throw new Error('Не найден ID старого поля ' + getFieldName(field, entity.kind === 'smart'));
        if (entity.kind === 'smart') {
          await api('userfieldconfig.delete', {
            moduleId: 'crm',
            id
          });
        } else {
          await api(entity.method.replace('.list', '.delete'), {
            id
          });
        }
      }

      // Перенос старых настроек нумерации одной сущности
      async function migrateLegacyEntity(entity) {
        const fields = await getMigrationFields(entity);
        const smart = entity.kind === 'smart';
        const beforeName = getEntityFieldName(entity, LEGACY_BEFORE_FIELD);
        const afterName = getEntityFieldName(entity, LEGACY_AFTER_FIELD);
        const configName = getEntityFieldName(entity, 'CONFIG_AUTO_NUMERATION');
        const beforeField = fields.find(field => getFieldName(field, smart) === beforeName);
        const afterField = fields.find(field => getFieldName(field, smart) === afterName);
        const configField = fields.find(field => getFieldName(field, smart) === configName);

        if (!beforeField && !afterField) return {
          status: 'skipped',
          title: entity.title,
          reason: 'Старые поля не найдены'
        };

        if (configField) {
          const existingConfig = parseNumerationConfig(getFieldDefault(configField));
          if (typeof existingConfig.fullText === 'string' && existingConfig.fullText.trim() !== '') {
            return {
              status: 'skipped',
              title: entity.title,
              reason: 'В новой конфигурации уже заполнен fullText; старые поля оставлены'
            };
          }
        }

        const before = getFieldDefault(beforeField);
        const after = getFieldDefault(afterField);
        const fullText = before + '{{НОМЕР}}' + after;

        await saveMigrationConfig(entity, configField, fullText);

        if (beforeField) await deleteLegacyField(entity, beforeField);
        if (afterField) await deleteLegacyField(entity, afterField);

        return {
          status: 'success',
          title: entity.title,
          fullText
        };
      }

      // Запуск обновления старых настроек для всех сущностей
      async function migrateLegacyEntities() {
        if (busy) return;

        const confirmed = window.confirm('Будут найдены старые настройки нумерации во всех CRM-сущностях и смарт-процессах. Их значения будут перенесены в новую конфигурацию. После успешной проверки старые настройки будут удалены. Продолжить?');
        if (!confirmed) return;

        setBusy(true);
        setMessage('Выполняется обновление старой версии нумератора…');
        const results = [];

        try {
          for (const entity of entities) {
            try {
              const result = await migrateLegacyEntity(entity);
              results.push(result);
              log('Результат миграции:', result);
            } catch (error) {
              const result = {
                status: 'error',
                title: entity.title,
                reason: error.message
              };
              results.push(result);
              logError('Ошибка миграции сущности:', entity.title, error);
            }
          }

          await refreshStatus();

          const migrated = results.filter(item => item.status === 'success');
          const skipped = results.filter(item => item.status === 'skipped');
          const errors = results.filter(item => item.status === 'error');
          const lines = [
            'Обновление старой версии завершено.',
            'Успешно обновлено: ' + migrated.length,
            'Пропущено: ' + skipped.length,
            'Ошибок: ' + errors.length
          ];

          if (skipped.length) lines.push('\nПропущены:\n' + skipped.map(item => item.title + ': ' + item.reason).join('\n'));
          if (errors.length) lines.push('\nОшибки:\n' + errors.map(item => item.title + ': ' + item.reason).join('\n'));
          setMessage(lines.join('\n'), errors.length ? 'warning' : 'ok');
        } catch (error) {
          logError('Миграция завершилась с ошибкой:', error);
          setMessage('Ошибка миграции: ' + error.message, 'bad');
        } finally {
          setBusy(false);
          updateCreateButton();
        }
      }


      /**
       * ОБРАБОТЧИКИ
       */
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
      $('noOverwriteNumber').addEventListener('change', () => {
        if ($('noOverwriteNumber').checked) {
          $('continueInternalNumbering').disabled = false;
          $('spanCIN').classList.remove("disabled");
        } else {
          $('continueInternalNumbering').disabled = true;
          $('spanCIN').classList.add("disabled");
        }
      });
      $('migrateButton').addEventListener('click', migrateLegacyEntities);

      document.querySelectorAll('.entity-tabs .tab').forEach(tab => {
        tab.addEventListener('click', () => {
          const target = tab.dataset.tab;

          document.querySelectorAll('.entity-tabs .tab').forEach(item => item.classList.toggle('active', item === tab));

          $('configured').hidden = target !== 'configured';
          $('unconfigured').hidden = target !== 'unconfigured';
        });
      });


      /**
       * УВЕДОМЛЕНИЯ
       */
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