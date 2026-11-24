<fieldset class="person-biography-fields border rounded p-2 mb-3">
    <legend class="h6 w-auto px-1">{{ __('Biographical note') }}</legend>
    <div class="form-group">
        <label for="biography_text">{{ __('Biography text') }}</label>
        <textarea id="biography_text" name="biography_text" class="form-control" rows="6"></textarea>
    </div>
    <div class="form-group">
        <label for="biography_source">{{ __('Source / citation') }}</label>
        <textarea id="biography_source" name="biography_source" class="form-control" rows="2"
                  placeholder="{{ __('Title and URL, or bibliographic reference with page number') }}"></textarea>
        <small class="form-text text-muted">{{ __('A source is required when a biography is entered.') }}</small>
    </div>
    <div class="form-group mb-0">
        <label for="biography_accessed_at">{{ __('Accessed on (optional)') }}</label>
        <input type="date" id="biography_accessed_at" name="biography_accessed_at" class="form-control">
    </div>
    <small class="form-text text-muted">{{ __('Editor-supplied context, stored separately from GND information. To remove it, clear all three fields.') }}</small>
</fieldset>
