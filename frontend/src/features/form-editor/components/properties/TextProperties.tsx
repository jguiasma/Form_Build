import React from 'react';
import type { FormField } from '../../types/form-builder.types';
import LengthPatternProperties from './LengthPatternProperties';

interface Props {
  field: FormField;
  updateField: (id: string | number, updates: Partial<FormField>) => void;
}

const TextProperties: React.FC<Props> = ({ field, updateField }) => (
  <LengthPatternProperties field={field} updateField={updateField} showForbiddenWords />
);

export default TextProperties;
