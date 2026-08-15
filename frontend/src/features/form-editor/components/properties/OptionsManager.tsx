import React, { useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import _ from 'lodash';
import type { FieldOption, FormField } from '../../types/form-builder.types';

interface Props {
  field: FormField;
  updateField: (id: string | number, updates: Partial<FormField>) => void;
}

const newOptionId = () => `temp_option_${Math.random().toString(36).slice(2, 9)}`;

const OptionsManager: React.FC<Props> = ({ field, updateField }) => {
  const [newLabel, setNewLabel] = useState('');
  const options = field.options || [];

  const saveOptions = (nextOptions: FieldOption[]) => {
    if (!field.id) return;
    updateField(field.id, {
      options: nextOptions.map((option, index) => ({
        ...option,
        option_order: index + 1,
      })),
    });
  };

  const addOption = () => {
    const label = newLabel.trim();
    if (!label) return;

    saveOptions([
      ...options,
      {
        id: newOptionId(),
        label,
        value: _.snakeCase(label),
        option_order: options.length + 1,
      },
    ]);
    setNewLabel('');
  };

  const updateOption = (id: string | number, updates: Partial<FieldOption>) => {
    saveOptions(options.map((option) => (
      option.id === id ? { ...option, ...updates } : option
    )));
  };

  const updateChoice = (id: string | number, label: string) => {
    updateOption(id, {
      label,
      value: _.snakeCase(label),
    });
  };

  const deleteOption = (id: string | number) => {
    saveOptions(options.filter((option) => option.id !== id));
  };

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <label className="text-[10px] font-black text-slate-400 uppercase tracking-widest">
          Choices
        </label>
        <span className="text-[10px] font-bold text-slate-300">{options.length} options</span>
      </div>

      <div className="space-y-2">
        {options.map((option) => (
          <div key={option.id} className="flex items-center gap-2">
            <input
              type="text"
              value={option.label}
              onChange={(event) => updateChoice(option.id!, event.target.value)}
              className="flex-1 px-3 py-2 bg-slate-50 border border-slate-100 rounded-lg text-xs font-bold"
              placeholder="Choice"
            />
            <button
              type="button"
              onClick={() => deleteOption(option.id!)}
              className="p-2 text-slate-300 hover:text-rose-500 transition-colors"
              title="Delete option"
            >
              <Trash2 className="w-4 h-4" />
            </button>
          </div>
        ))}
      </div>

      <div className="flex items-center gap-2 pt-2 border-t border-slate-50">
        <input
          type="text"
          value={newLabel}
          onChange={(event) => setNewLabel(event.target.value)}
          onKeyDown={(event) => {
            if (event.key === 'Enter') addOption();
          }}
          placeholder="New choice..."
          className="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-lg text-xs font-bold"
        />
        <button
          type="button"
          onClick={addOption}
          disabled={!newLabel.trim()}
          className="p-2 bg-[#1148ad] text-white rounded-lg shadow-lg shadow-blue-500/20 active:scale-95 transition-all disabled:opacity-50"
          title="Add option"
        >
          <Plus className="w-4 h-4" />
        </button>
      </div>
    </div>
  );
};

export default OptionsManager;
