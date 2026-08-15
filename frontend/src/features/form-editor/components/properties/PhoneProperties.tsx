import React from 'react';
import type { FormField } from '../../types/form-builder.types';
import LengthPatternProperties from './LengthPatternProperties';

interface Props {
  field: FormField;
  updateField: (id: string | number, updates: Partial<FormField>) => void;
}

const PhoneProperties: React.FC<Props> = ({ field, updateField }) => (
  <div className="space-y-6">
    <LengthPatternProperties
      field={field}
      updateField={updateField}
      patternPlaceholder="^\\+?[0-9]{8,15}$"
    />

    <PhoneCountryFormatProperties field={field} updateField={updateField} />
  </div>
);

const PhoneCountryFormatProperties: React.FC<Props> = ({ field, updateField }) => {
  const rules = field.validation_rules || {};

  const updateRule = (value: string) => {
    if (!field.id) return;
    updateField(field.id, {
      validation_rules: {
        ...rules,
        phone_country_format: value || null,
      },
    });
  };

  return (
    <div>
      <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">
        Phone Country Format
      </label>
      <select
        value={rules.phone_country_format || ''}
        onChange={(event) => updateRule(event.target.value)}
        className="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl text-xs font-black shadow-inner"
      >
        <option value="">Generic international</option>
        <option value="TN">Tunisia</option>
        <option value="FR">France</option>
        <option value="US">United States</option>
      </select>
      <p className="mt-2 text-[10px] font-semibold text-slate-400">
        Adds a predefined country-specific phone validation pattern.
      </p>
    </div>
  );
};

export default PhoneProperties;
