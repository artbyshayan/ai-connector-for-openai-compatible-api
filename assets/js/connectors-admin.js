const CONNECTOR_ID = 'openai-compatible';
const DEFAULT_API_KEY_SETTING = 'connectors_ai_openai_compatible_api_key';
const DEFAULT_BASE_URL_SETTING = 'ai_connector_for_openai_compatible_base_url';
const DEFAULT_API_KEY_DESCRIPTION =
  'کلید API را می توانید از هر پلتفرمی که با استاندارد OpenAI Compatible API سازگار است دریافت کنید.';
const DEFAULT_BASE_URL_DESCRIPTION =
  'آدرس اندپوینت سرویسی که از آن API دریافت کرده اید را اینجا وارد کنید.';

let connectorsApi = null;
let scriptModuleData = {};

function getScriptModuleData() {
  try {
    const script = document.querySelector(
      'script[id="wp-script-module-data-options-connectors-wp-admin"]'
    );
    if (script && script.textContent) {
      return JSON.parse(script.textContent);
    }
  } catch (error) {
    // Ignore malformed data and fall back to defaults.
  }
  return {};
}

function getModuleConfig() {
  const data = scriptModuleData.openaiCompatible || {};

  return {
    baseUrlSettingName:
      typeof data.baseUrlSettingName === 'string' && data.baseUrlSettingName
        ? data.baseUrlSettingName
        : DEFAULT_BASE_URL_SETTING,
    effectiveBaseUrl:
      typeof data.effectiveBaseUrl === 'string' ? data.effectiveBaseUrl : '',
    baseUrlSource:
      typeof data.baseUrlSource === 'string' ? data.baseUrlSource : 'none',
    baseUrlEditable: data.baseUrlEditable !== false,
    apiKeyDescription:
      typeof data.apiKeyDescription === 'string' && data.apiKeyDescription
        ? data.apiKeyDescription
        : DEFAULT_API_KEY_DESCRIPTION,
    baseUrlDescription:
      typeof data.baseUrlDescription === 'string' && data.baseUrlDescription
        ? data.baseUrlDescription
        : DEFAULT_BASE_URL_DESCRIPTION,
  };
}

function translate(text) {
  const i18n = window.wp && window.wp.i18n;
  return i18n && typeof i18n.__ === 'function' ? i18n.__(text) : text;
}

function formatString(template, value) {
  const i18n = window.wp && window.wp.i18n;
  if (i18n && typeof i18n.sprintf === 'function') {
    return i18n.sprintf(template, value);
  }
  return template.replace('%s', value);
}

function normalizeBaseUrl(value) {
  let url = typeof value === 'string' ? value.trim() : '';
  if (!url) {
    return '';
  }

  if (!/^[a-z][a-z0-9+.-]*:\/\//i.test(url)) {
    url = 'https://' + url.replace(/^\/+/, '');
  }

  url = url.replace(/\/+$/, '');

  try {
    const parsed = new URL(url);
    if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
      return '';
    }
    if (!parsed.host || /\s/.test(parsed.host)) {
      return '';
    }
  } catch (error) {
    return '';
  }

  return url;
}

function useOpenAiCompatibleState(props, moduleConfig) {
  const wp = window.wp;
  const coreData = wp.coreData;
  const useSelect = wp.data.useSelect;

  const plugin = props.plugin || {};
  const pluginFile = typeof plugin.file === 'string' ? plugin.file : '';
  const pluginBasename = pluginFile.replace(/\.php$/, '');

  const authentication = props.authentication || {};
  const settingName =
    typeof authentication.settingName === 'string' && authentication.settingName
      ? authentication.settingName
      : DEFAULT_API_KEY_SETTING;

  const selected = useSelect(
    function (select) {
      const coreSelect = select(coreData.store);
      const siteSettings = coreSelect.getEntityRecord('root', 'site');
      const settingsResolved = coreSelect.hasFinishedResolution('getEntityRecord', [
        'root',
        'site',
      ]);

      const apiKeyValue = siteSettings ? siteSettings[settingName] : undefined;
      const currentApiKey = typeof apiKeyValue === 'string' ? apiKeyValue : '';

      const baseUrlValue = siteSettings
        ? siteSettings[moduleConfig.baseUrlSettingName]
        : undefined;
      const storedBaseUrl = typeof baseUrlValue === 'string' ? baseUrlValue : '';

      let canInstallPlugins = false;
      if (typeof coreSelect.canUser === 'function') {
        canInstallPlugins = !!coreSelect.canUser('create', {
          kind: 'root',
          name: 'plugin',
        });
      }

      let pluginStatus = 'active';
      let canManagePlugins = true;

      if (pluginFile) {
        const pluginRecord = coreSelect.getEntityRecord(
          'root',
          'plugin',
          pluginBasename
        );
        const pluginResolved = coreSelect.hasFinishedResolution(
          'getEntityRecord',
          ['root', 'plugin', pluginBasename]
        );

        if (!pluginResolved) {
          pluginStatus = 'checking';
          canManagePlugins = undefined;
        } else if (pluginRecord) {
          canManagePlugins = true;
          pluginStatus =
            pluginRecord.status === 'active' ||
            pluginRecord.status === 'network-active'
              ? 'active'
              : 'inactive';
        } else {
          canManagePlugins = false;
          pluginStatus = plugin.isActivated
            ? 'active'
            : plugin.isInstalled
              ? 'inactive'
              : 'not-installed';
        }
      } else if (!settingsResolved) {
        pluginStatus = 'checking';
      }

      return {
        currentApiKey: currentApiKey,
        storedBaseUrl: storedBaseUrl,
        settingsResolved: settingsResolved,
        pluginStatus: pluginStatus,
        canManagePlugins: canManagePlugins,
        canInstallPlugins: canInstallPlugins,
      };
    },
    [settingName, pluginBasename, moduleConfig.baseUrlSettingName, pluginFile]
  );

  return {
    settingName: settingName,
    currentApiKey: selected.currentApiKey,
    storedBaseUrl: selected.storedBaseUrl,
    settingsResolved: selected.settingsResolved,
    pluginStatus: selected.pluginStatus,
  };
}

function OpenAiCompatibleSettings(props) {
  const React = window.wp.element;
  const useState = React.useState;
  const createElement = React.createElement;
  const components = window.wp.components;
  const Button = components.Button;
  const TextControl = components.TextControl;
  const VStack = components.__experimentalVStack;
  const HStack = components.__experimentalHStack;
  const useDispatch = window.wp.data.useDispatch;
  const coreDispatch = useDispatch(window.wp.coreData.store);
  const noticesDispatch = useDispatch(window.wp.notices.store);

  const apiKeyState = useState(props.initialApiKey);
  const apiKey = apiKeyState[0];
  const setApiKey = apiKeyState[1];

  const baseUrlState = useState(props.initialBaseUrl);
  const baseUrl = baseUrlState[0];
  const setBaseUrl = baseUrlState[1];

  const savingState = useState(false);
  const isSaving = savingState[0];
  const setIsSaving = savingState[1];

  const errorState = useState(null);
  const saveError = errorState[0];
  const setSaveError = errorState[1];

  const apiKeyEditable = !props.apiKeyReadOnly;
  const baseUrlEditable = !props.baseUrlReadOnly;
  const hasEditableField = apiKeyEditable || baseUrlEditable;
  const showRemove =
    !hasEditableField &&
    !props.isExternallyConfiguredKey &&
    (props.isConnected || props.hasStoredApiKey);

  const canSave =
    (apiKeyEditable ? apiKey.trim() !== '' : true) &&
    (baseUrlEditable ? baseUrl.trim() !== '' : true);

  async function handleSave() {
    if (isSaving) {
      return;
    }

    setSaveError(null);

    const payload = {};
    let normalizedBaseUrl = '';

    if (baseUrlEditable) {
      normalizedBaseUrl = normalizeBaseUrl(baseUrl);
      if (!normalizedBaseUrl) {
        setSaveError(
          translate(
            'The Base URL is not valid. Enter a full URL starting with http:// or https://.'
          )
        );
        return;
      }
      payload[props.baseUrlSettingName] = normalizedBaseUrl;
    }

    const trimmedApiKey = apiKey.trim();
    if (apiKeyEditable) {
      if (!trimmedApiKey) {
        setSaveError(translate('Enter your API key.'));
        return;
      }
      payload[props.settingName] = trimmedApiKey;
    }

    if (Object.keys(payload).length === 0) {
      return;
    }

    setIsSaving(true);

    try {
      const record = await coreDispatch.saveEntityRecord(
        'root',
        'site',
        payload,
        { throwOnError: true }
      );

      if (
        baseUrlEditable &&
        record &&
        typeof record[props.baseUrlSettingName] === 'string' &&
        record[props.baseUrlSettingName] !== normalizedBaseUrl
      ) {
        throw new Error(
          translate(
            'The Base URL is not valid. Enter a full URL starting with http:// or https://.'
          )
        );
      }

      if (apiKeyEditable) {
        const returnedKey =
          record && typeof record[props.settingName] === 'string'
            ? record[props.settingName]
            : '';
        if (!returnedKey || returnedKey === props.previousApiKey) {
          throw new Error(
            translate(
              'It was not possible to connect to the connector using this key.'
            )
          );
        }
      }

      props.onConnected();

      if (noticesDispatch && noticesDispatch.createSuccessNotice) {
        noticesDispatch.createSuccessNotice(
          formatString(
            translate('%s connected successfully.'),
            props.connectorName
          ),
          { id: 'connector-connect-success', type: 'snackbar' }
        );
      }
    } catch (error) {
      setSaveError(
        error && error.message
          ? error.message
          : translate(
              'It was not possible to connect to the connector using this key.'
            )
      );
    } finally {
      setIsSaving(false);
    }
  }

  async function handleRemove() {
    if (isSaving) {
      return;
    }

    setSaveError(null);
    setIsSaving(true);

    try {
      await coreDispatch.saveEntityRecord(
        'root',
        'site',
        { [props.settingName]: '' },
        { throwOnError: true }
      );

      props.onDisconnected();

      if (noticesDispatch && noticesDispatch.createSuccessNotice) {
        noticesDispatch.createSuccessNotice(
          formatString(
            translate('%s disconnected.'),
            props.connectorName
          ),
          { id: 'connector-disconnect-success', type: 'snackbar' }
        );
      }
    } catch (error) {
      if (noticesDispatch && noticesDispatch.createErrorNotice) {
        noticesDispatch.createErrorNotice(
          formatString(
            translate('Failed to disconnect %s.'),
            props.connectorName
          ),
          { id: 'connector-disconnect-error', type: 'snackbar' }
        );
      }
      setSaveError(
        error && error.message
          ? error.message
          : translate('Failed to disconnect.')
      );
    } finally {
      setIsSaving(false);
    }
  }

  const children = [
    createElement(TextControl, {
      key: 'base-url',
      label: translate('Base URL'),
      value: baseUrl,
      onChange: function (value) {
        if (baseUrlEditable) {
          setSaveError(null);
          setBaseUrl(value);
        }
      },
      placeholder: 'https://api.example.com/v1',
      disabled: !baseUrlEditable || isSaving,
      autoComplete: 'off',
      spellCheck: false,
      help: props.baseUrlDescription,
    }),
    createElement(TextControl, {
      key: 'api-key',
      label: translate('API Key'),
      value: apiKey,
      onChange: function (value) {
        if (apiKeyEditable) {
          setSaveError(null);
          setApiKey(value);
        }
      },
      placeholder: props.isExternallyConfiguredKey
        ? ''
        : translate('Enter your API key'),
      disabled: !apiKeyEditable || isSaving,
      autoComplete: 'off',
      spellCheck: false,
      help: props.apiKeyDescription,
    }),
  ];

  if (saveError) {
    children.push(
      createElement(
        'p',
        {
          key: 'error',
          role: 'alert',
          className: 'connector-settings__error',
          style: { color: '#cc1818', margin: 0 },
        },
        saveError
      )
    );
  }

  let footer = null;
  if (hasEditableField) {
    footer = createElement(
      HStack,
      {
        key: 'footer',
        justify: 'flex-start',
      },
      createElement(
        Button,
        {
          __next40pxDefaultSize: true,
          variant: 'primary',
          disabled: !canSave || isSaving,
          accessibleWhenDisabled: true,
          isBusy: isSaving,
          onClick: handleSave,
        },
        translate('Save')
      )
    );
  } else if (showRemove) {
    footer = createElement(
      HStack,
      {
        key: 'footer',
        justify: 'flex-start',
      },
      createElement(
        Button,
        {
          variant: 'link',
          isDestructive: true,
          disabled: isSaving,
          onClick: handleRemove,
        },
        translate('Remove and replace')
      )
    );
  }

  if (footer) {
    children.push(footer);
  }

  return createElement(
    VStack,
    {
      spacing: 4,
      className: 'connector-settings',
      style: !hasEditableField
        ? { '--wp-components-color-background': '#f0f0f0' }
        : undefined,
    },
    children
  );
}

function OpenAiCompatibleConnectorCard(props) {
  const React = window.wp.element;
  const useState = React.useState;
  const useRef = React.useRef;
  const createElement = React.createElement;
  const components = window.wp.components;
  const Button = components.Button;
  const HStack = components.__experimentalHStack;

  const moduleConfig = getModuleConfig();
  const state = useOpenAiCompatibleState(props, moduleConfig);

  const expandedState = useState(false);
  const isExpanded = expandedState[0];
  const setIsExpanded = expandedState[1];

  const connectedState = useState(
    Boolean(props.authentication && props.authentication.isConnected)
  );
  const isConnected = connectedState[0];
  const setConnectedState = connectedState[1];

  const actionButtonRef = useRef(null);

  const authentication = props.authentication || {};
  const keySource =
    typeof authentication.keySource === 'string'
      ? authentication.keySource
      : 'none';
  const isExternallyConfiguredKey =
    keySource === 'env' || keySource === 'constant';
  const hasStoredApiKey = !!state.currentApiKey;

  const apiKeyReadOnly =
    isConnected || isExternallyConfiguredKey || hasStoredApiKey;
  const baseUrlReadOnly =
    isConnected ||
    !moduleConfig.baseUrlEditable ||
    (hasStoredApiKey && !!state.storedBaseUrl);

  const settingsKey =
    apiKeyReadOnly && baseUrlReadOnly ? 'read-only' : 'setup';

  const initialBaseUrl = moduleConfig.baseUrlEditable
    ? state.storedBaseUrl
    : moduleConfig.effectiveBaseUrl;

  let initialApiKey = '';
  if (isExternallyConfiguredKey) {
    initialApiKey = '••••••••••••••••';
  } else if (apiKeyReadOnly) {
    initialApiKey = state.currentApiKey;
  }

  function handleToggle() {
    if (state.pluginStatus === 'checking') {
      return;
    }
    setIsExpanded(!isExpanded);
  }

  function handleConnected() {
    setConnectedState(true);
    setIsExpanded(false);
    if (actionButtonRef.current && actionButtonRef.current.focus) {
      actionButtonRef.current.focus();
    }
  }

  function handleDisconnected() {
    setConnectedState(false);
    if (actionButtonRef.current && actionButtonRef.current.focus) {
      actionButtonRef.current.focus();
    }
  }

  let buttonLabel;
  if (isExpanded) {
    buttonLabel = translate('Cancel');
  } else if (state.pluginStatus === 'checking') {
    buttonLabel = translate('Checking…');
  } else if (isConnected) {
    buttonLabel = translate('Edit');
  } else {
    buttonLabel = translate('Set up');
  }

  const actionArea = createElement(
    HStack,
    { spacing: 3, expanded: false },
    isConnected
      ? createElement(
          'span',
          {
            className: 'connector-item__connected-label',
            style: {
              color: '#345b37',
              backgroundColor: '#eff8f0',
              padding: '4px 12px',
              borderRadius: '2px',
              fontSize: '13px',
              fontWeight: 500,
              whiteSpace: 'nowrap',
            },
          },
          translate('Connected')
        )
      : null,
    createElement(
      Button,
      {
        ref: actionButtonRef,
        variant: isExpanded || isConnected ? 'tertiary' : 'secondary',
        size: 'compact',
        onClick: handleToggle,
        disabled: state.pluginStatus === 'checking',
        accessibleWhenDisabled: true,
      },
      buttonLabel
    )
  );

  const settings =
    isExpanded && state.pluginStatus === 'active' && state.settingsResolved
      ? createElement(OpenAiCompatibleSettings, {
          key: settingsKey,
          settingName: state.settingName,
          baseUrlSettingName: moduleConfig.baseUrlSettingName,
          apiKeyDescription: moduleConfig.apiKeyDescription,
          baseUrlDescription: moduleConfig.baseUrlDescription,
          initialBaseUrl: initialBaseUrl,
          initialApiKey: initialApiKey,
          previousApiKey: state.currentApiKey,
          apiKeyReadOnly: apiKeyReadOnly,
          baseUrlReadOnly: baseUrlReadOnly,
          isConnected: isConnected,
          hasStoredApiKey: hasStoredApiKey,
          isExternallyConfiguredKey: isExternallyConfiguredKey,
          connectorName: props.name || 'OpenAI Compatible API',
          onConnected: handleConnected,
          onDisconnected: handleDisconnected,
        })
      : null;

  const ConnectorItem = connectorsApi.__experimentalConnectorItem;

  return createElement(
    ConnectorItem,
    {
      className: 'connector-item--openai-compatible',
      logo: props.logo,
      name: props.name,
      description: props.description,
      actionArea: actionArea,
    },
    settings
  );
}

function registerConnectorCard() {
  if (!connectorsApi || typeof connectorsApi.__experimentalRegisterConnector !== 'function') {
    return;
  }

  const connector =
    scriptModuleData && scriptModuleData.connectors
      ? scriptModuleData.connectors[CONNECTOR_ID]
      : null;

  const config = {
    render: OpenAiCompatibleConnectorCard,
  };

  if (connector) {
    config.name = connector.name;
    config.description = connector.description;
    config.type = connector.type;
    if (connector.authentication) {
      config.authentication = connector.authentication;
    }
    if (connector.plugin) {
      config.plugin = connector.plugin;
    }
  }

  connectorsApi.__experimentalRegisterConnector(CONNECTOR_ID, config);
}

function boot() {
  if (window.__aiConnectorOpenAiCompatibleConnectorsRegistered) {
    return;
  }
  window.__aiConnectorOpenAiCompatibleConnectorsRegistered = true;

  scriptModuleData = getScriptModuleData();

  import('@wordpress/connectors')
    .then(function (module) {
      connectorsApi = module;
      registerConnectorCard();
    })
    .catch(function (error) {
      if (window.console && typeof window.console.error === 'function') {
        window.console.error(
          'AI Connector for OpenAI Compatible API: failed to load the connectors UI.',
          error
        );
      }
    });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot);
} else {
  boot();
}
