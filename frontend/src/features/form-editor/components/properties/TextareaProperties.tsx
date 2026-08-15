import React from 'react';
import type { FormField } from '../../types/form-builder.types';
import LengthPatternProperties from './LengthPatternProperties';

interface Props {
  field: FormField;
  updateField: (id: string | number, updates: Partial<FormField>) => void;
}

const TextareaProperties: React.FC<Props> = ({ field, updateField }) => {
  const rules = field.validation_rules || {};

  const updateRule = (key: string, value: any) => {
    updateField(field.id!, {
      validation_rules: { ...rules, [key]: value }
    });
  };

  return (
    <div className="space-y-6">
      <div>
        <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">Rows (Height)</label>
        <input
          type="range"
          min={3}
          max={10}
          value={rules.rows || 4}
          onChange={(e) => updateRule('rows', Number(e.target.value))}
          className="w-full accent-[#1148ad]"
        />
        <div className="flex items-center justify-between mt-1">
          <span className="text-[10px] font-bold text-slate-400">3 rows</span>
          <span className="text-xs font-black text-[#1148ad]">{rules.rows || 4} rows</span>
          <span className="text-[10px] font-bold text-slate-400">10 rows</span>
        </div>
      </div>

      <LengthPatternProperties field={field} updateField={updateField} showForbiddenWords />

      {rules.max_length && (
        <div className="p-3 bg-slate-50 border border-slate-100 rounded-xl">
          <p className="text-[10px] font-bold text-slate-500 text-center">
            Character limit: <span className="text-[#1148ad] font-black">{rules.max_length}</span>
          </p>
        </div>
      )}
    </div>
  );
};

export default TextareaProperties;
