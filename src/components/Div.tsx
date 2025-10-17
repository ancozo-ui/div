import React from 'react';

export interface DivProps extends React.HTMLAttributes<HTMLDivElement> {
  /**
   * 컴포넌트의 추가 클래스명
   */
  className?: string;
  /**
   * 자식 요소
   */
  children?: React.ReactNode;
}

/**
 * Div 컴포넌트는 기본적인 div 요소를 래핑한 컴포넌트입니다.
 * 
 * @example
 * ```tsx
 * <Div className="my-div">
 *   내용을 여기에 작성하세요
 * </Div>
 * ```
 */
export const Div: React.FC<DivProps> = ({ 
  className, 
  children, 
  ...props 
}) => {
  return (
    <div 
      className={className}
      {...props}
    >
      {children}
    </div>
  );
};
