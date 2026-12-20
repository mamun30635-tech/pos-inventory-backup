(function () {
  var ctx = document.modelContext;
  if (!ctx || typeof ctx.registerTool !== 'function') {
    return;
  }
  var el = document.getElementById('ame-public-profile');
  var profile = {};
  try {
    profile = el ? JSON.parse(el.textContent || '{}') : {};
  } catch (e) {
    profile = {};
  }
  function readOnly(name, description, run) {
    return ctx.registerTool({
      name: name,
      description: description,
      inputSchema: { type: 'object', properties: {} },
      annotations: { readOnlyHint: true, openWorldHint: false },
      execute: run
    });
  }
  readOnly('get_shop_profile', 'Public shop name, address, phone, and website.', function () {
    return {
      name: profile.name || '',
      description: profile.description || '',
      url: profile.url || '',
      telephone: profile.telephone || '',
      email: profile.email || '',
      address: profile.address || ''
    };
  });
  readOnly('list_public_pages', 'Canonical public page URLs.', function () {
    return profile.pages || {};
  });
})();
