import React from 'react';
import type { FormField } from '../../types/form-builder.types';

interface Props {
  field: FormField;
  updateField: (id: string | number, updates: Partial<FormField>) => void;
  patternPlaceholder?: string;
  showForbiddenWords?: boolean;
}

const isInvalidRegex = (pattern?: string | null) => {
  if (!pattern) return false;

  try {
    new RegExp(pattern);
    return false;
  } catch {
    return true;
  }
};

const LengthPatternProperties: React.FC<Props> = ({
  field,
  updateField,
  patternPlaceholder = '[a-z0-9]+',
  showForbiddenWords = false,
}) => {
  const rules = field.validation_rules || {};
  const hasMinLength = rules.min_length !== null && rules.min_length !== undefined && rules.min_length !== '';
  const hasMaxLength = rules.max_length !== null && rules.max_length !== undefined && rules.max_length !== '';
  const hasInvalidLengthRange = hasMinLength && hasMaxLength && Number(rules.min_length) > Number(rules.max_length);
  const hasInvalidPattern = isInvalidRegex(rules.pattern);

  const updateRule = (key: string, value: string | number | string[] | null) => {
    if (!field.id) return;
    updateField(field.id, {
      validation_rules: { ...rules, [key]: value },
    });
  };

  return (
    <div className="space-y-6">
      <div className="grid grid-cols-2 gap-4">
        <div>
          <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Min Length</label>
          <input
            type="number"
            value={rules.min_length || ''}
            onChange={(event) => updateRule('min_length', event.target.value ? Number(event.target.value) : null)}
            className="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl text-xs font-black shadow-inner"
          />
        </div>
        <div>
          <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Max Length</label>
          <input
            type="number"
            value={rules.max_length || ''}
            onChange={(event) => updateRule('max_length', event.target.value ? Number(event.target.value) : null)}
            className="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl text-xs font-black shadow-inner"
          />
        </div>
      </div>

      {hasInvalidLengthRange && (
        <div className="p-3 bg-red-50 border border-red-100 rounded-xl">
          <p className="text-[10px] font-bold text-red-600 text-center">
            Invalid length: min length must be less than or equal to max length.
          </p>
        </div>
      )}

      <div>
        <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Regex Pattern</label>
        <input
          type="text"
          value={rules.pattern || ''}
          onChange={(event) => updateRule('pattern', event.target.value)}
          placeholder={patternPlaceholder}
          className={`w-full px-4 py-3 bg-slate-50 border rounded-xl text-xs font-mono font-bold shadow-inner ${
            hasInvalidPattern ? 'border-red-200' : 'border-slate-100'
          }`}
        />
        {hasInvalidPattern && (
          <p className="mt-2 text-[10px] font-bold text-red-600">
            Invalid regex pattern. Example: ^[a-zA-Z ]+$
          </p>
        )}
      </div>

      {showForbiddenWords && (
        <div>
          <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Forbidden Words</label>
          <input
            type="text"
            value={(rules.forbidden_words || []).join(', ')}
            onChange={(event) => updateRule(
              'forbidden_words',
              event.target.value
                .split(',')
                .map((word) => word.trim())
                .filter(Boolean)
            )}
            placeholder="spam, fake, test"
            className="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl text-xs font-bold shadow-inner"
          />
          <p className="mt-2 text-[10px] font-semibold text-slate-400">
            The field will reject values containing these words.
          </p>
        </div>
      )}
    </div>
  );
};

export default LengthPatternProperties;
