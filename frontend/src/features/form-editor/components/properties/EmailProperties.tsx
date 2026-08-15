import React from 'react';
import { Mail } from 'lucide-react';
import type { FormField } from '../../types/form-builder.types';

interface Props {
  field: FormField;
  updateField: (id: string | number, updates: Partial<FormField>) => void;
}

const EmailProperties: React.FC<Props> = ({ field, updateField }) => {
  const rules = field.validation_rules || {};

  const updateRule = (key: string, value: any) => {
    if (!field.id) return;
    updateField(field.id, {
      validation_rules: { ...rules, [key]: value },
    });
  };

  return (
    <div className="space-y-4">
      <div className="p-4 bg-violet-50 border border-violet-100 rounded-2xl space-y-3">
        <div className="flex items-center gap-3">
           <div className="p-2 bg-violet-500 rounded-lg text-white">
             <Mail className="w-4 h-4" />
           </div>
           <span className="text-xs font-black text-violet-700 uppercase tracking-tight">Active Validation</span>
        </div>
        <p className="text-[10px] font-bold text-violet-600/80 leading-relaxed">
          This field enforces strict <span className="text-violet-900 font-extrabold">RFC 5322</span> email format validation.
          The user's input must contain an '@' symbol and a valid domain extension.
        </p>
      </div>

      <div>
        <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">
          Allowed Domains
        </label>
        <input
          type="text"
          value={(rules.allowed_domains || []).join(', ')}
          onChange={(event) => updateRule(
            'allowed_domains',
            event.target.value
              .split(',')
              .map((domain) => domain.trim().replace(/^@/, '').toLowerCase())
              .filter(Boolean)
          )}
          placeholder="vaerdia.com, opencare.com"
          className="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl text-xs font-bold shadow-inner"
        />
        <p className="mt-2 text-[10px] font-semibold text-slate-400">
          Leave empty to accept every valid email domain.
        </p>
      </div>
    </div>
  );
};

export default EmailProperties;
