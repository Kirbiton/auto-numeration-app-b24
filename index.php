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
  <h1>Автонумерация в CRM</h1>
  <div class="panel">
    <h2>Добавить сущность</h2>
    <div class="toolbar">
      <select id="entitySelect" style="flex:0.33;min-width:240px">
        <option value="">Загрузка сущностей…</option>
      </select>
      <input type="text" name="Название поля" id="numerationFieldName" class="inputText" placeholder="Название поля с номером" style="flex:0.33">
      <button id="createButton" style="flex:0.12" disabled>Создать поле</button>
      <button id="deleteButton" style="flex:0.12; background:#bd4545" disabled>Удалить поля</button>
      <button id="settingButton" style="flex:0.1">Нас</button>
    </div>
    <div class="settings collapsed" id="settingsSection">
      <div class="text-fields">
        
        <div class="descrAndInput">
          <div style="display:flex;flex-direction:row">
            <p>Текст нумерации</p>
            <div class="icon-tooltip">
              <i data-lucide="circle-alert"></i>
              <span class="tooltip-text">{{НОМЕР}} обязательно должен быть написан</span>
            </div>
          </div>
          <input type="text" name="Текст нумерации" id="textFull" class="inputText" placeholder="Текст нумерации">
        </div>    

        <div class="descrAndInput">
          <div style="display:flex;flex-direction:row">
            <p>Сколько минимум чисел в номер</p>
            <div class="icon-tooltip">
              <i data-lucide="circle-alert"></i>
              <span class="tooltip-text">Пример. Выбрали 4, номер 16, итоговый номер - 0016</span>
            </div>
          </div>
          <input type="number" name="Чисел в номере (до 10)" id="minNumber" class="inputNumber" placeholder="Чисел в номере (до 10)" min="1" max="10">
        </div>        
        
        <div class="textFinalNumber">
          <p class="muted">Итоговый номер: </p><p class="muted" id="finalNumber">1</p>
        </div> 

        <div class="descrAndInput">
          <div style="display:flex;flex-direction:row">
            <p>Не перезаписывать поле с номером, если оно уже заполнено</p>
            <div class="icon-tooltip">
              <i data-lucide="circle-alert"></i>
              <span class="tooltip-text">Если автоматическая нумерация нужна не всем элементам</span>
            </div>
          </div>
          <label class="switch">
            <input type="checkbox" id="NoOverwriteNumber">
            <span class="slider"></span>
          </label>
        </div>

        <div class="descrAndInput">
          <div style="display:flex;flex-direction:row">
            <p>Продолжать внутренне нумеровать элементы</p>
            <div class="icon-tooltip">
              <i data-lucide="circle-alert"></i>
              <span class="tooltip-text">Пример. № 1, КМП-123, № 3</span>
            </div>
          </div>
          <label class="switch">
            <input type="checkbox" id="continueInternalNumbering" disabled>
            <span class="slider disabled" id="spanCIN"></span>
          </label>
        </div>        
        
      </div> 
      
    </div>
    <div id="message" class="muted"></div>
  </div>
  <div class="panel">
    <h2>Настроенные сущности</h2>
    <div id="configured" class="muted">Проверка…</div>
  </div>
  <div class="panel">
    <h2>Не настроенные сущности</h2>
    <div id="unconfigured" class="muted">Проверка…</div>
  </div>
</div>
<script>
(function () {
  'use strict';
  lucide.createIcons();
  // Переменные
  const INT_FIELD_NAME = 'INTEGER_AUTO_NUMERATION';
  const STRING_FIELD_NAME = 'STRING_AUTO_NUMERATION';
  const CONFIG_FIELD_NAME = 'CONFIG_AUTO_NUMERATION';

  const FIELD_DEFINITIONS = [
    { name: INT_FIELD_NAME, type: 'integer', label: 'Автом. номер', sort: 100 },
    { name: STRING_FIELD_NAME, type: 'string', label: 'Номер', sort: 110 },
    { name: CONFIG_FIELD_NAME, type: 'string', label: 'Конфиг авто нумерации', sort: 120 }
  ];
  const HANDLER_URL = 'https://bg59.online/Apps/test-b24-document-info/handler.php?key=b3faf5b59faee6b97dced60141d976d0984dab72496639c2';
  const NUMERIC_TYPES = ['integer', 'double'];
  const LOG_PREFIX = '[Integer auto numeration]';
  const STANDARD_ENTITIES = [
    {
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
  const $ = id => document.getElementById(id);
  const log = (...args) => console.log(LOG_PREFIX, ...args);
  const warn = (...args) => console.warn(LOG_PREFIX, ...args);
  const logError = (...args) => console.error(LOG_PREFIX, ...args);


  // Функции
  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, char => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    }[char]));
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
    log('REST ->', method, params);
    return new Promise((resolve, reject) => {
      BX24.callMethod(method, params, function (response) {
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
        log('REST <-', method, 'OK за', ms, 'мс', {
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
      const page = await apiPage(method, { ...params, start });
      const batch = extract(page.data);
      if (Array.isArray(batch)) {
        all.push(...batch);
      }
      if (page.next == null) {
        break;
      }
      start = Number(page.next);
    }
    log('getAll', method, 'получено записей:', all.length);
    return all;
  }
  function requiredEventFor(entity) {
    return entity.kind === 'smart' ? SMART_EVENT : entity.event;
  }
  async function ensureEventBindings() {
    const configured = scanResults.filter(x => x.configured);
    log('Настроенные сущности:', configured.map(x => x.title));
    const requiredEvents = new Set(
      configured.map(requiredEventFor).filter(Boolean)
    );
    log('Нужные события:', [...requiredEvents]);
    if (!requiredEvents.size) {
      warn('Нет настроенных сущностей - события не регистрируем');
      return { bound: [], existing: [], removed: [], errors: [] };
    }
    const registered = await api('event.get', {});
    const ours = (Array.isArray(registered) ? registered : []).filter(item => item.handler === HANDLER_URL);
    log('Все зарегистрированные события приложения:', registered);
    log('События на наш обработчик:', ours);
    const result = { bound: [], existing: [], removed: [], errors: [] };
    for (const eventName of requiredEvents) {
      try {
        const matches = ours.filter(item =>
          String(item.event).toUpperCase() === eventName
        );
        if (matches.length) {
          log('Событие уже зарегистрировано:', eventName, matches);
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
              log('Дубль удалён:', eventName, 'auth_type:', duplicate.auth_type);
              result.removed.push(eventName + ' (auth_type ' + duplicate.auth_type + ')');
            }
          }
          continue;
        }
        const bindParams = { event: eventName, handler: HANDLER_URL };
        if (isAdminUser && currentUserId) {
          bindParams.auth_type = currentUserId;
        }
        await api('event.bind', bindParams);
        log('Событие зарегистрировано:', eventName, 'auth_type:', bindParams.auth_type || 0);
        result.bound.push(eventName);
      } catch (error) {
        logError('Не удалось зарегистрировать', eventName, error);
        result.errors.push(eventName + ': ' + error.message);
      }
    }
    log('Итог регистрации событий:', result);
    return result;
  }
  function isNumericType(type) {
    return NUMERIC_TYPES.includes(String(type).toLowerCase());
  }
  async function inspectStandard(entity) {
    const fields = await getAll(entity.method);

    const fieldsStatus = FIELD_DEFINITIONS.map(definition => {
      const fieldName = 'UF_CRM_' + definition.name;
      const field = fields.find(item => item.FIELD_NAME === fieldName) || null;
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
    });

    const missingFields = fieldsStatus.filter(item => !item.exists).map(item => item.label);
    const wrongTypeFields = fieldsStatus.filter(item => item.exists && !item.correctType).map(item => item.label + ' (тип: ' + item.actualType + ')');

    log('Проверка четырёх полей у', entity.title, fieldsStatus);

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

    log('Проверка четырёх полей у смарт-процесса', entity.title, fieldsStatus);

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
    const standard = STANDARD_ENTITIES.map(e => ({ ...e }));
    try {
      const user = await api('user.current', {});
      currentUserId = Number(user && user.ID) || 0;
      isAdminUser = Boolean(await api('user.admin', {}));
      log('Текущий пользователь:', currentUserId, 'user.admin:', isAdminUser, 'BX24.isAdmin():', BX24.isAdmin());
    } catch (error) {
      logError('Не удалось получить текущего пользователя:', error);
    }
    let smart = [];
    try {
      const types = await getAll(
        'crm.type.list',
        {},
        data => (data && Array.isArray(data.types) ? data.types : [])
      );
      smart = types.map(type => ({
        key: 'smart_' + type.id,
        title: type.title || ('Смарт-процесс ' + type.id),
        kind: 'smart',
        configId: type.id,
        entityTypeId: type.entityTypeId
      }));
      log('Смарт-процессы:', smart);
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
        return entity.kind === 'smart'
          ? await inspectSmart(entity)
          : await inspectStandard(entity);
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
    log('Результат проверки:', results);
    renderList('configured', results.filter(x => x.configured), true);
    renderList(
      'unconfigured',
      results.filter(x => !x.configured),
      false
    );
    let bindings = { bound: [], existing: [], removed: [], errors: [] };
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

      const status = entity.error
        ? '<span class="status warning">Ошибка проверки</span><div class="small">' + escapeHtml(entity.error) + '</div>'
        : configured
          ? '<span class="status ok">Все поля настроены</span>'
          : '<span class="status bad">Не настроена</span><div class="icon-tooltip"><i data-lucide="circle-alert"></i><span class="tooltip-text">' + escapeHtml(statusDetails.join('; ') || 'Не все четыре поля настроены') + '</span></div>';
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
      tr.querySelector('.chooseEntity').addEventListener('click', () => {
        $('entitySelect').value = entity.key;
        loadTextDefaultsForSelectedEntity();
        updateCreateButton();
        changeFunalNumber();
        window.scrollTo({ top: 0, behavior: 'smooth' });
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

  function loadTextDefaultsForSelectedEntity() {
    const key = $('entitySelect').value;
    const selected = scanResults.find(item => item.key === key);

    const readDefault = fieldStatus => {
      if (!fieldStatus || !fieldStatus.field) return '';
      const settings = fieldStatus.field.settings || fieldStatus.field.SETTINGS || {};
      const value = settings.DEFAULT_VALUE;
      return value == null ? '' : String(value);
    };

    const config = selected && selected.fieldsStatus
      ? selected.fieldsStatus.find(item => item.key === CONFIG_FIELD_NAME)
      : null;

    const JSONConfig = readDefault(config);
    const dataConfig = JSONConfig == '' ? '' : JSON.parse(JSONConfig);

    $('textFull').value = dataConfig == '' ? '{{НОМЕР}}' : dataConfig.fullText;
    $('minNumber').value = dataConfig == '' ? 1 : dataConfig.minNumber;
    $('NoOverwriteNumber').checked = dataConfig == '' ? false : dataConfig.NoOverwriteNumber == "Y" ? true : false;
    $('continueInternalNumbering').checked = dataConfig == '' ? false : dataConfig.continueInternalNumbering == "Y" ? true : false;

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
          log('DEFAULT_VALUE обновлён:', existing.fieldName, textValues);
        }

        continue;
      }

      const fieldLabel = definition.name === INT_FIELD_NAME && ($('numerationFieldName').value !== null || $('numerationFieldName').value !== '') ? $('numerationFieldName').value : definition.label;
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
        field.SETTINGS = { DEFAULT_VALUE: textValues };
      }

      results.push(await api(entity.addMethod, { fields: field }));
    }

    return results;
  }

  async function createSmartField(entity, status, textValues) {
    const entityId = 'CRM_' + String(entity.configId);
    const results = [];

    for (const definition of FIELD_DEFINITIONS) {
      const existing = status.fieldsStatus.find(item => item.key === definition.name);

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
          log('DEFAULT_VALUE смарт-процесса обновлён:', existing.fieldName, textValues);
        }

        continue;
      }

      const fieldLabel = definition.name === INT_FIELD_NAME && ($('numerationFieldName').value !== null || $('numerationFieldName').value !== '') ? $('numerationFieldName').value : definition.label;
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
        editFormLabel: { ru: fieldLabel }
      };

      if (definition.name === CONFIG_FIELD_NAME) {
        field.settings = { DEFAULT_VALUE: textValues };
      }

      results.push(await api('userfieldconfig.add', { moduleId: 'crm', field: field }));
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
      "minNumber": ${$('minNumber').value}
    }`;

    setBusy(true);
    setMessage('Проверяем поля, создаём недостающие и сохраняем «Текст до/после»…');
    log('Создание/обновление полей для', entity, textValues);

    try {
      const status = entity.kind === 'smart'
        ? await inspectSmart(entity)
        : await inspectStandard(entity);

      const changed = entity.kind === 'smart'
        ? await createSmartField(entity, status, textValues)
        : await createStandardField(entity, status, textValues);

      log('Результат создания/обновления полей:', changed);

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

  function minNumberCheck(){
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

  function changeFunalNumber(){
    let txtFull = $('textFull').value;
    let minNumber = $('minNumber').value;
    let testNumber = "1";
    let testNumberLength = testNumber.length;

    if (minNumber > testNumberLength){
      for(let i = 0; i < minNumber - testNumberLength;i++){
        testNumber = "0" + testNumber;
      }
    }

    let date = new Date();

    txtFull = txtFull.replace(
      /\{\{ДАТА(?:~([^}]*))?\}\}/g,
      (match, format) => formatDateTemplate(format ?? '', date)
    );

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
        log('Поле уже отсутствует:', definition.name);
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

      log('Стандартное поле удалено:', existing.fieldName, fieldId);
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
        log('Поле смарт-процесса уже отсутствует:', definition.name);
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

      log('Поле смарт-процесса удалено:', existing.fieldName, fieldId);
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

      log(
        'Событие оставлено: оно ещё требуется другой сущности',
        eventName
      );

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

        log(
          'Регистрация события удалена:',
          eventName,
          HANDLER_URL,
          binding.auth_type
        );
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
      const status = entity.kind === 'smart'
        ? await inspectSmart(entity)
        : await inspectStandard(entity);

      // Удаляем поля в зависимости от типа сущности.
      const deletedFields = entity.kind === 'smart'
        ? await deleteSmartField(entity, status)
        : await deleteStandardField(entity, status);

      log('Результат удаления полей:', deletedFields);

      // Отвязываем событие, только если оно больше
      // не требуется другим настроенным сущностям.
      const eventResult = await removeEventBindingsForEntity(entity);

      log('Результат удаления событий:', eventResult);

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
  $('entitySelect').addEventListener('change', () => {
    loadTextDefaultsForSelectedEntity();
    updateCreateButton();
    changeFunalNumber();
  });
  $('textFull').addEventListener('input', changeFunalNumber);
  $('minNumber').addEventListener('input', () => {
    minNumberCheck();
    changeFunalNumber();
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
  $('NoOverwriteNumber').addEventListener('change', () =>{
    if ($('NoOverwriteNumber').checked) {
      $('continueInternalNumbering').disabled = false;
      $('spanCIN').classList.remove("disabled");
    } else {
      $('continueInternalNumbering').disabled = true;
      $('spanCIN').classList.add("disabled");
    }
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
  BX24.init(function () {
    log('BX24 инициализирован', BX24.getDomain());
    loadEntities()
      .catch(error => {
        logError('Ошибка загрузки CRM:', error);
        setMessage('Ошибка загрузки CRM: ' + error.message, 'bad');
      })
      .finally(() => {
        log('Вызов BX24.installFinish (вне режима установки - пустая функция)');
        BX24.installFinish();
      });
  });
  
  
})();
</script>
</body>
</html>
