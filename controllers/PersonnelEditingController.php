<?php
declare(strict_types=1);

final class PersonnelEditingController
{
    public function __construct(private PersonnelEditing $editing) {}
    public function handle(array $user, bool $save=false): void
    {
        if($save && !validCsrf()){http_response_code(403);echo 'Solicitud inválida.';return;}
        $raw=($save?$_POST:$_GET)['id']??null;
        if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,9}$/D',$raw)){http_response_code(400);echo 'Identificador inválido.';return;}
        $id=(int)$raw;
        $row=$this->editing->find($id);
        if(!$row){http_response_code(404);echo 'Personal no encontrado.';return;}
        if(!(int)$row['activo']){http_response_code(409);echo 'Sólo se puede editar personal activo.';return;}
        $error='';
        if($save){
            try{$this->editing->save($id,$_POST,(int)$user['id_usuario']);redirectTo('/personal/ficha?id='.$id);}
            catch(InvalidArgumentException|DomainException){http_response_code(422);$error='Datos inválidos o DNI ya registrado. Revisá los campos.';}
            catch(UnexpectedValueException){http_response_code(409);$error='El registro cambió o tiene asignaciones vigentes. Recargá la ficha y revisá la función.';}
            catch(OutOfBoundsException){http_response_code(404);echo 'Personal no encontrado.';return;}
        }
        // Keep the persisted identity and optimistic token separate from editable draft values.
        $values=$row;
        $snapshot=PersonnelEditing::fingerprint($row);
        if($save){
            foreach(['dni','nombre','apellido','telefono_whatsapp','funcion_operativa','valor_hora'] as $key){
                $values[$key]=is_string($_POST[$key]??null)?$_POST[$key]:'';
            }
            $snapshot=is_string($_POST['snapshot']??null)?$_POST['snapshot']:'';
        }
        renderView('personnel/edit',['row'=>$row,'values'=>$values,'snapshot'=>$snapshot,'error'=>$error]);
    }
}
